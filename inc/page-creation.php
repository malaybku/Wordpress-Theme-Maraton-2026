<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_pages() {
	return [
		'home' => [ 'Home', 'template-onepage.php' ], 'about-marathon' => [ 'About Marathon', 'template-about.php' ],
		'marathon-route' => [ 'Marathon Route', 'template-route.php' ], 'registration' => [ 'Registration', 'template-registration.php' ],
		'registration-information' => [ 'Participant Registration Information', 'template-registration.php' ],
		'gallery' => [ 'Event Gallery', 'template-gallery.php' ], 'contact' => [ 'Contact', 'template-contact.php' ],
		'verify-registration' => [ 'Registration Verification', 'template-verify.php' ],
		'privacy-policy' => [ 'Privacy Policy', '' ], 'admin-login' => [ 'Participant Login / Register', 'template-admin-login.php' ],
	];
}

add_action( 'after_switch_theme', function () {
	bmw_create_tables();
	bmw_register_roles();
	bmw_private_dir();
	$ids = [];
	foreach ( bmw_pages() as $slug => [ $title, $tpl ] ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) { $ids[ $slug ] = $existing->ID; continue; } // never duplicate or overwrite content
		$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '' ] );
		if ( $id && ! is_wp_error( $id ) ) {
			if ( $tpl ) update_post_meta( $id, '_wp_page_template', 'page-templates/' . $tpl );
			$ids[ $slug ] = $id;
		}
	}
	if ( ! empty( $ids['home'] ) ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $ids['home'] ); }

	// Primary menu (only once).
	$menu_name = 'BMW Primary Menu';
	if ( ! wp_get_nav_menu_object( $menu_name ) ) {
		$mid = wp_create_nav_menu( $menu_name );
		foreach ( [ 'home','about-marathon','marathon-route','registration','gallery' ] as $s ) {
			if ( empty( $ids[ $s ] ) ) continue;
			wp_update_nav_menu_item( $mid, 0, [ 'menu-item-object-id' => $ids[ $s ], 'menu-item-object' => 'page',
				'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ] );
		}
		wp_update_nav_menu_item( $mid, 0, [ 'menu-item-title' => 'Participants Login / Register', 'menu-item-url' => bmw_page_url( 'admin-login' ), 'menu-item-status' => 'publish' ] );
		$loc = get_theme_mod( 'nav_menu_locations', [] ); $loc['primary'] = $mid; set_theme_mod( 'nav_menu_locations', $loc );
	}
	update_option( 'bmw_pages', $ids );
	flush_rewrite_rules();
} );

function bmw_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

// Expose page templates registered by folder.
add_filter( 'theme_page_templates', function ( $t ) {
	return $t + [ 'page-templates/template-about.php' => 'About Marathon', 'page-templates/template-route.php' => 'Marathon Route',
		'page-templates/template-registration.php' => 'Registration', 'page-templates/template-gallery.php' => 'Gallery',
		'page-templates/template-contact.php' => 'Contact', 'page-templates/template-verify.php' => 'Verify Registration',
		'page-templates/template-admin-login.php' => 'Participant Login / Register', 'page-templates/template-onepage.php' => 'One Page (all sections)' ];
} );

/** One-page site: section anchors. */
function bmw_anchor( $id ) { return home_url( '/#' . $id ); }

function bmw_onepage_nav() {
	$items = [ 'home' => 'Home', 'about' => 'About Marathon', 'route' => 'Marathon Route', 'registration' => 'Registration', 'gallery' => 'Gallery' ];
	echo '<ul class="menu">';
	foreach ( $items as $id => $l ) echo '<li><a data-s="' . esc_attr( $id ) . '" href="' . esc_url( is_front_page() ? '#' . $id : bmw_anchor( $id ) ) . '">' . esc_html( $l ) . '</a></li>';
	$portal_url = admin_url( 'admin.php?page=' . BMW_PAGE );
	$is_participant = is_user_logged_in() && current_user_can( 'bmw_participant_portal' ) && ! current_user_can( 'bmw_view_participants' );
	$login_url = $is_participant ? $portal_url : bmw_page_url( 'admin-login' );
	$login_label = $is_participant ? 'Participant Portal' : 'Participants Login / Register';
	echo '<li><a href="' . esc_url( $login_url ) . '">' . esc_html( $login_label ) . '</a></li></ul>';
}

/** The separate pages still exist but send visitors to the matching section (verification keeps its code). */
add_action( 'template_redirect', function () {
	if ( ! is_page() ) return;
	$map = [ 'about-marathon' => 'about', 'marathon-route' => 'route', 'registration' => 'registration', 'registration-information' => 'registration',
		'gallery' => 'gallery', 'contact' => 'home', 'verify-registration' => 'verify' ];
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	if ( ! isset( $map[ $slug ] ) ) return;
	$url = home_url( '/' );
	if ( 'verify' === $map[ $slug ] && ! empty( $_GET['code'] ) ) $url = add_query_arg( 'code', rawurlencode( sanitize_text_field( wp_unslash( $_GET['code'] ) ) ), $url );
	wp_safe_redirect( $url . '#' . $map[ $slug ], 302 ); exit;
} );
