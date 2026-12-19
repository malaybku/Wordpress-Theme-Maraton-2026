<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_route_stops() {
	global $wpdb;
	return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}bmw_routes ORDER BY sequence_no, id" );
}

/** Hash of the waypoint coordinates; stored road geometry is only trusted while this still matches. */
function bmw_route_hash( $stops ) {
	$parts = [];
	foreach ( $stops as $s ) $parts[] = ( null === $s->latitude ? '-' : (float) $s->latitude ) . ',' . ( null === $s->longitude ? '-' : (float) $s->longitude );
	return md5( implode( '|', $parts ) );
}

function bmw_route_ready( $stops ) {
	if ( count( $stops ) < 2 ) return false;
	foreach ( $stops as $s ) if ( null === $s->latitude || null === $s->longitude ) return false;
	return true;
}

/** Data handed to the public map. */
function bmw_route_data() {
	$stops = bmw_route_stops(); $geo = get_option( 'bmw_route_geometry' ); $prov = false; $out = [];
	foreach ( $stops as $s ) {
		if ( $s->is_provisional ) $prov = true;
		$out[] = [ 'name' => $s->name, 'desc' => $s->description, 'type' => $s->marker_type,
			'lat' => null === $s->latitude ? null : (float) $s->latitude, 'lng' => null === $s->longitude ? null : (float) $s->longitude ];
	}
	$valid = $geo && ! empty( $geo['coords'] ) && ( $geo['hash'] ?? '' ) === bmw_route_hash( $stops );
	return [ 'stops' => $out, 'ready' => bmw_route_ready( $stops ), 'provisional' => $prov,
		'geometry' => $valid ? $geo['coords'] : null, 'distanceKm' => $valid ? round( $geo['distance_m'] / 1000, 2 ) : null,
		'reduceMotion' => false ];
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! bmw_is_onepage() ) return;
	wp_enqueue_style( 'leaflet', BMW_URI . '/assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
	wp_enqueue_script( 'leaflet', BMW_URI . '/assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
	wp_enqueue_script( 'bmw-route', BMW_URI . '/assets/js/route-map.js', [ 'leaflet' ], BMW_VERSION, true );
	wp_localize_script( 'bmw-route', 'BMW_ROUTE', bmw_route_data() );
} );

/* ---------- Save stops ---------- */
add_action( 'admin_post_bmw_save_route', function () {
	global $wpdb;
	check_admin_referer( 'bmw_save_route' );
	if ( ! current_user_can( 'bmw_manage_routes' ) ) wp_die( 'Not allowed.', 403 );
	$t = $wpdb->prefix . 'bmw_routes'; $rows = [];
	foreach ( (array) ( $_POST['stop'] ?? [] ) as $s ) {
		if ( ! empty( $s['remove'] ) ) continue;
		$name = sanitize_text_field( wp_unslash( $s['name'] ?? '' ) );
		if ( '' === $name ) continue;
		$coord = function ( $v, $lim ) { $v = trim( (string) $v ); return ( '' !== $v && is_numeric( $v ) && abs( (float) $v ) <= $lim ) ? round( (float) $v, 7 ) : null; };
		$lat = $coord( $s['lat'] ?? '', 90 ); $lng = $coord( $s['lng'] ?? '', 180 );
		if ( null === $lat || null === $lng ) $lat = $lng = null; // never keep half a coordinate
		$type = in_array( $s['type'] ?? '', [ 'start', 'via', 'finish' ], true ) ? $s['type'] : 'via';
		$rows[] = [ 'id' => absint( $s['id'] ?? 0 ), 'seq' => (float) ( $s['seq'] ?? 0 ), 'name' => $name, 'description' => sanitize_textarea_field( wp_unslash( $s['desc'] ?? '' ) ) ?: null,
			'latitude' => $lat, 'longitude' => $lng, 'marker_type' => $type, 'is_provisional' => ( ! empty( $s['verified'] ) && null !== $lat ) ? 0 : 1 ];
	}
	usort( $rows, fn( $a, $b ) => $a['seq'] <=> $b['seq'] );
	$keep = [];
	foreach ( $rows as $i => $r ) {
		$data = [ 'sequence_no' => $i + 1, 'name' => $r['name'], 'description' => $r['description'], 'latitude' => $r['latitude'],
			'longitude' => $r['longitude'], 'marker_type' => $r['marker_type'], 'is_provisional' => $r['is_provisional'] ];
		if ( $r['id'] && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE id = %d", $r['id'] ) ) ) { $wpdb->update( $t, $data, [ 'id' => $r['id'] ] ); $keep[] = $r['id']; }
		else { $wpdb->insert( $t, $data ); $keep[] = (int) $wpdb->insert_id; }
	}
	if ( $keep ) $wpdb->query( "DELETE FROM $t WHERE id NOT IN (" . implode( ',', array_map( 'intval', $keep ) ) . ')' );
	else $wpdb->query( "DELETE FROM $t" );
	bmw_audit( 'route_saved', 'route', 0, count( $rows ) . ' stops' );
	set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', 'Route saved. If you changed any coordinates, fetch the road route again.' ], 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bmw-route' ) ); exit;
} );

/* ---------- Save road geometry (fetched in the admin's browser from the routing service) ---------- */
add_action( 'wp_ajax_bmw_save_geometry', function () {
	check_ajax_referer( 'bmw_geometry', 'nonce' );
	if ( ! current_user_can( 'bmw_manage_routes' ) ) wp_send_json_error( 'Not allowed.', 403 );
	$coords = json_decode( wp_unslash( $_POST['coords'] ?? '' ), true ); $dist = (float) ( $_POST['distance'] ?? 0 );
	if ( ! is_array( $coords ) || count( $coords ) < 2 || count( $coords ) > 30000 || $dist <= 0 ) wp_send_json_error( 'Invalid route data.' );
	$clean = [];
	foreach ( $coords as $c ) {
		if ( ! is_array( $c ) || count( $c ) < 2 || ! is_numeric( $c[0] ) || ! is_numeric( $c[1] ) || abs( $c[1] ) > 90 || abs( $c[0] ) > 180 ) wp_send_json_error( 'Invalid coordinate.' );
		$clean[] = [ round( (float) $c[1], 6 ), round( (float) $c[0], 6 ) ]; // stored as [lat, lng]
	}
	update_option( 'bmw_route_geometry', [ 'coords' => $clean, 'distance_m' => $dist, 'hash' => bmw_route_hash( bmw_route_stops() ),
		'source' => 'OSRM driving', 'fetched_at' => current_time( 'mysql' ) ], false );
	bmw_audit( 'route_geometry_saved', 'route', 0, round( $dist / 1000, 2 ) . ' km' );
	wp_send_json_success( [ 'km' => round( $dist / 1000, 2 ) ] );
} );

/* ---------- Admin editor ---------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'bmw-marathon_page_bmw-route' !== $hook ) return;
	wp_enqueue_style( 'leaflet', BMW_URI . '/assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
	wp_enqueue_script( 'leaflet', BMW_URI . '/assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
	wp_enqueue_script( 'bmw-route-admin', BMW_URI . '/assets/js/route-admin.js', [ 'leaflet' ], BMW_VERSION, true );
	wp_localize_script( 'bmw-route-admin', 'BMW_ADMIN_ROUTE', [ 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'bmw_geometry' ) ] );
} );

function bmw_page_route() {
	if ( ! current_user_can( 'bmw_manage_routes' ) ) wp_die( 'Not allowed.', 403 );
	$stops = bmw_route_stops(); $geo = get_option( 'bmw_route_geometry' );
	$fresh = $geo && ( $geo['hash'] ?? '' ) === bmw_route_hash( $stops );
	echo '<div class="wrap">'; bmw_notices();
	bmw_admin_header( 'Marathon route', 'Verify checkpoints, map coordinates and prepare the public race route.' );
	echo '<p>Enter verified coordinates for each stop, or click "Pick on map" and click the exact location. Tick "Verified" only after you have checked the point on the ground or on an official source. Unverified stops show the route as provisional on the website.</p>';
	echo '<p><strong>Road route:</strong> ' . ( $fresh ? esc_html( round( $geo['distance_m'] / 1000, 2 ) . ' km, fetched ' . $geo['fetched_at'] ) : 'not fetched, or out of date after a coordinate change.' ) . '</p>';
	echo '<div class="bmw-admin-map mb-4"><div id="bmw-admin-map"></div></div>';
	echo '<div class="card bmw-admin-card"><div class="card-body"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_save_route">'; wp_nonce_field( 'bmw_save_route' );
	echo '<table class="widefat striped table table-hover align-middle" id="bmw-stops" style="max-width:1200px"><thead><tr><th>Order</th><th>Name</th><th>Description</th><th>Latitude</th><th>Longitude</th><th>Marker</th><th>Verified</th><th></th></tr></thead><tbody>';
	foreach ( $stops as $i => $s ) bmw_stop_row( $i, $s );
	echo '</tbody></table><p><button type="button" class="btn btn-outline-secondary" id="bmw-add-stop">Add location</button> <button class="btn btn-primary">Save route</button> ';
	echo '<button type="button" class="btn btn-outline-secondary" id="bmw-fetch-road">Fetch road route and distance</button> <span id="bmw-road-msg" class="ms-2 text-muted"></span></p></form></div></div>';
	echo '<p class="description">The road route is requested from the public OSRM routing service (driving profile) through your browser, then stored on this site so visitors never depend on it. To force the route along a specific road (for example Pratapbagan Main Road on the return), add a location on that road before the finish.</p>';
	echo '<script type="application/json" id="bmw-stops-json">' . wp_json_encode( array_map( fn( $s ) => [ 'name' => $s->name, 'lat' => $s->latitude, 'lng' => $s->longitude, 'type' => $s->marker_type ], $stops ) ) . '</script></div>';
}

function bmw_stop_row( $i, $s ) {
	$n = 'stop[' . $i . ']';
	echo '<tr><td><input type="hidden" name="' . $n . '[id]" value="' . (int) ( $s->id ?? 0 ) . '"><input type="number" step="0.1" class="form-control form-control-sm" name="' . $n . '[seq]" value="' . esc_attr( $s->sequence_no ?? $i + 1 ) . '"></td>';
	echo '<td><input name="' . $n . '[name]" value="' . esc_attr( $s->name ?? '' ) . '" class="form-control form-control-sm"></td><td><input class="form-control form-control-sm" name="' . $n . '[desc]" value="' . esc_attr( $s->description ?? '' ) . '"></td>';
	echo '<td><input class="form-control form-control-sm lat" name="' . $n . '[lat]" size="11" value="' . esc_attr( $s->latitude ?? '' ) . '"></td><td><input class="form-control form-control-sm lng" name="' . $n . '[lng]" size="11" value="' . esc_attr( $s->longitude ?? '' ) . '"></td>';
	echo '<td><select class="form-select form-select-sm" name="' . $n . '[type]">'; foreach ( [ 'start' => 'Start', 'via' => 'Via', 'finish' => 'Finish' ] as $v => $l ) echo '<option value="' . $v . '"' . selected( $s->marker_type ?? 'via', $v, false ) . '>' . $l . '</option>'; echo '</select></td>';
	echo '<td><input type="checkbox" class="form-check-input" name="' . $n . '[verified]" value="1"' . checked( empty( $s->is_provisional ) && isset( $s->id ), true, false ) . '></td>';
	echo '<td><button type="button" class="btn btn-outline-secondary pick">Pick on map</button> <label><input type="checkbox" class="form-check-input" name="' . $n . '[remove]" value="1"> Remove</label></td></tr>';
}
