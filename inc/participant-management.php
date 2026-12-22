<?php
if ( ! defined( 'ABSPATH' ) ) exit;

const BMW_PAGE = 'bmw-participants';

function bmw_statuses()  { return [ 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected' ]; }
function bmw_pay_statuses() { return [ 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived' ]; }

/** key => [label, type, section, required, options] */
function bmw_fields() {
	$cats = wp_list_pluck( bmw_categories(), 'name' );
	$sizes = array_filter( array_map( 'trim', explode( ',', (string) bmw_get( 'tshirt_sizes' ) ) ) );
	$bg = [ 'A+','A-','B+','B-','AB+','AB-','O+','O-' ];
	return [
		'full_name' => [ 'Full name', 'text', 'p', 1 ], 'bib_name' => [ 'Name for BIB', 'text', 'p', 0 ],
		'date_of_birth' => [ 'Date of birth', 'date', 'p', 1 ],
		'gender' => [ 'Gender', 'select', 'p', 1, [ 'Male','Female','Other' ] ], 'blood_group' => [ 'Blood group', 'select', 'p', 0, $bg ],
		'government_id_number' => [ 'Government ID number', 'text', 'p', 0 ],
		'mobile_number' => [ 'Mobile number', 'tel', 'p', 1 ], 'email' => [ 'Email', 'email', 'p', 0 ],
		'emergency_contact_name' => [ 'Emergency contact name', 'text', 'p', 0 ], 'emergency_relationship' => [ 'Emergency contact relationship', 'text', 'p', 0 ],
		'emergency_phone' => [ 'Emergency contact phone', 'tel', 'p', 0 ],
		'residential_address' => [ 'Residential address', 'textarea', 'p', 0 ], 'medical_conditions' => [ 'Medical conditions / allergy / asthma / medication', 'textarea', 'p', 0 ],
		'race_category' => [ 'Race category', $cats ? 'select' : 'text', 'p', 1, $cats ], 't_shirt_size' => [ 'T-shirt size', $sizes ? 'select' : 'text', 'p', 0, $sizes ],
		'estimated_finish_time' => [ 'Estimated finish time', 'text', 'p', 0 ], 'previous_timing_link' => [ 'Previous timing link', 'url', 'p', 0 ],
		'running_club' => [ 'School / running club / organization', 'text', 'p', 0 ],
		'guardian_name' => [ 'Guardian name', 'text', 'g', 0 ], 'guardian_relationship' => [ 'Guardian relationship', 'text', 'g', 0 ],
		'guardian_mobile' => [ 'Guardian mobile', 'tel', 'g', 0 ], 'guardian_id_number' => [ 'Guardian government ID', 'text', 'g', 0 ],
		'guardian_presence' => [ 'Guardian will be present at the event', 'checkbox', 'g', 0 ],
		'declaration_accepted' => [ 'Signed declaration / consent received on the paper form', 'checkbox', 'p', 1 ],
	];
}

function bmw_participant( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_participants WHERE id = %d", $id ), ARRAY_A );
}

function bmw_collect( $in ) {
	$d = [];
	foreach ( bmw_fields() as $k => $f ) {
		$v = wp_unslash( $in[ $k ] ?? '' );
		switch ( $f[1] ) {
			case 'textarea': $v = sanitize_textarea_field( $v ); break;
			case 'email': $v = sanitize_email( $v ); break;
			case 'url': $v = esc_url_raw( $v ); break;
			case 'checkbox': $v = empty( $in[ $k ] ) ? 0 : 1; break;
			default: $v = sanitize_text_field( $v );
		}
		$d[ $k ] = ( '' === $v ) ? null : $v;
	}
	$d['bib_number'] = strtoupper( sanitize_text_field( wp_unslash( $in['bib_number'] ?? '' ) ) ) ?: null;
	$d['registration_fee'] = ( isset( $in['registration_fee'] ) && '' !== $in['registration_fee'] ) ? round( (float) $in['registration_fee'], 2 ) : null;
	$d['admin_remarks'] = sanitize_textarea_field( wp_unslash( $in['admin_remarks'] ?? '' ) ) ?: null;
	$d['registration_status'] = array_key_exists( $in['registration_status'] ?? '', bmw_statuses() ) ? $in['registration_status'] : null;
	$d['payment_status'] = array_key_exists( $in['payment_status'] ?? '', bmw_pay_statuses() ) ? $in['payment_status'] : null;
	return $d;
}

function bmw_validate( &$d, $id ) {
	$e = [];
	foreach ( bmw_fields() as $k => $f ) if ( $f[3] && empty( $d[ $k ] ) ) $e[] = $f[0] . ' is required.';
	$dob = $d['date_of_birth'];
	if ( $dob ) {
		$dt = DateTime::createFromFormat( 'Y-m-d', $dob );
		if ( ! $dt || $dt->format( 'Y-m-d' ) !== $dob || $dt > new DateTime( 'today' ) ) { $e[] = 'Date of birth is not valid.'; $dob = null; }
	}
	$d['date_of_birth'] = $dob;
	$d['age'] = bmw_calc_age( $dob );
	foreach ( [ 'mobile_number','emergency_phone','guardian_mobile' ] as $k )
		if ( $d[ $k ] && ! preg_match( '/^\+?[0-9][0-9\s-]{7,16}$/', $d[ $k ] ) ) $e[] = bmw_fields()[ $k ][0] . ' is not a valid phone number.';
	if ( $d['email'] === '' ) $d['email'] = null;
	$min = (int) bmw_get( 'min_age' );
	if ( null !== $d['age'] && $min && $d['age'] < $min ) $e[] = "Participant is below the minimum age of $min.";
	if ( null !== $d['age'] && $d['age'] < 18 ) {
		foreach ( [ 'guardian_name','guardian_relationship','guardian_mobile' ] as $k ) if ( empty( $d[ $k ] ) ) $e[] = bmw_fields()[ $k ][0] . ' is required for participants under 18.';
		if ( empty( $d['guardian_presence'] ) ) $e[] = 'Guardian presence must be confirmed for participants under 18.';
	}
	$cats = wp_list_pluck( bmw_categories(), 'name' );
	if ( $cats && $d['race_category'] && ! in_array( $d['race_category'], $cats, true ) ) $e[] = 'Race category is not one of the configured categories.';
	if ( $d['bib_number'] && bmw_bib_exists( $d['bib_number'], $id ) ) $e[] = 'That BIB number is already assigned.';
	return $e;
}

function bmw_default_fee( $cat ) {
	foreach ( bmw_categories() as $c ) if ( $c['name'] === $cat && is_numeric( $c['fee'] ) ) return (float) $c['fee'];
	return is_numeric( bmw_get( 'registration_fee' ) ) ? (float) bmw_get( 'registration_fee' ) : null;
}

function bmw_url( $args = [] ) { return add_query_arg( $args + [ 'page' => BMW_PAGE ], admin_url( 'admin.php' ) ); }

/* ---------- Save ---------- */
add_action( 'admin_post_bmw_save_participant', function () {
	global $wpdb;
	$t = $wpdb->prefix . 'bmw_participants';
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'bmw_save_' . $id );
	if ( ! current_user_can( $id ? 'bmw_edit_participants' : 'bmw_add_participants' ) ) wp_die( 'Not allowed.', 403 );
	$d = bmw_collect( $_POST );
	$errors = bmw_validate( $d, $id );
	$back = $id ? bmw_url( [ 'action' => 'edit', 'id' => $id ] ) : bmw_url( [ 'action' => 'add' ] );
	if ( $errors ) { set_transient( 'bmw_form_' . get_current_user_id(), [ 'errors' => $errors, 'data' => $d ], 120 ); wp_safe_redirect( $back ); exit; }

	$can_approve = current_user_can( 'bmw_approve_participants' );
	if ( ! $can_approve ) { unset( $d['registration_status'] ); }
	if ( null === $d['registration_fee'] && ! $id ) $d['registration_fee'] = bmw_default_fee( $d['race_category'] );
	$d['updated_at'] = current_time( 'mysql' );

	$wpdb->query( 'START TRANSACTION' );
	if ( $id ) {
		$cur = bmw_participant( $id );
		if ( ! $cur ) { $wpdb->query( 'ROLLBACK' ); wp_die( 'Participant not found.' ); }
		if ( empty( $d['bib_number'] ) ) $d['bib_number'] = $cur['bib_number'] ?: bmw_next_bib();
		if ( null === $d['payment_status'] ) $d['payment_status'] = $cur['payment_status'];
		$ok = false !== $wpdb->update( $t, $d, [ 'id' => $id ] );
	} else {
		$d['registration_id'] = bmw_next_registration_id();
		if ( empty( $d['bib_number'] ) ) $d['bib_number'] = bmw_next_bib();
		$d['registration_status'] = $d['registration_status'] ?? 'pending';
		$d['payment_status'] = $d['payment_status'] ?? ( bmw_get( 'default_payment_status', 'unpaid' ) ?: 'unpaid' );
		$d['created_by'] = get_current_user_id();
		$d['created_at'] = $d['updated_at'];
		$ok = (bool) $wpdb->insert( $t, $d );
		$id = (int) $wpdb->insert_id;
	}
	if ( ! $ok || ! $id ) { $wpdb->query( 'ROLLBACK' ); wp_die( 'Could not save the participant. Nothing was changed.' ); }
	$wpdb->query( 'COMMIT' );
	bmw_audit( empty( $_POST['id'] ) ? 'participant_created' : 'participant_updated', 'participant', $id );
	if ( empty( $_POST['id'] ) ) do_action( 'bmw_participant_created', $id );

	$up = bmw_handle_uploads( $id );
	if ( $up ) set_transient( 'bmw_notice_' . get_current_user_id(), [ 'warn', 'Saved, but some files were not uploaded: ' . implode( ' ', $up ) ], 120 );
	else set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', 'Participant saved.' ], 120 );
	wp_safe_redirect( bmw_url( [ 'action' => 'view', 'id' => $id ] ) ); exit;
} );

function bmw_delete_participant_record( $id ) {
	global $wpdb;
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d", $id ) ) as $doc )
		if ( $p = bmw_doc_path( $doc ) ) wp_delete_file( $p );
	$wpdb->delete( $wpdb->prefix . 'bmw_documents', [ 'participant_id' => $id ] );
	$wpdb->delete( $wpdb->prefix . 'bmw_participants', [ 'id' => $id ] );
	bmw_audit( 'participant_deleted', 'participant', $id );
}

/* ---------- Row actions ---------- */
add_action( 'admin_post_bmw_participant_action', function () {
	global $wpdb;
	$id = absint( $_REQUEST['id'] ?? 0 ); $op = sanitize_key( $_REQUEST['op'] ?? '' );
	check_admin_referer( "bmw_pa_{$op}_{$id}" );
	$t = $wpdb->prefix . 'bmw_participants'; $dest = bmw_url( [ 'action' => 'view', 'id' => $id ] ); $msg = [ 'success', 'Done.' ];
	switch ( $op ) {
		case 'approve': case 'reject':
			if ( ! current_user_can( 'bmw_approve_participants' ) ) wp_die( 'Not allowed.', 403 );
			$wpdb->update( $t, [ 'registration_status' => 'approve' === $op ? 'approved' : 'rejected', 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $id ] );
			bmw_audit( $op, 'participant', $id ); $msg[1] = 'Status updated.'; break;
		case 'set_bib':
			if ( ! current_user_can( 'bmw_edit_participants' ) ) wp_die( 'Not allowed.', 403 );
			$bib = strtoupper( sanitize_text_field( wp_unslash( $_POST['bib_number'] ?? '' ) ) );
			if ( ! $bib ) { $msg = [ 'error', 'Enter a BIB number.' ]; break; }
			if ( bmw_bib_exists( $bib, $id ) ) { $msg = [ 'error', 'That BIB number is already assigned.' ]; break; }
			$wpdb->update( $t, [ 'bib_number' => $bib, 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $id ] );
			bmw_audit( 'bib_assigned', 'participant', $id, $bib ); $msg[1] = 'BIB updated.'; break;
		case 'delete_doc':
			if ( ! current_user_can( 'bmw_delete_participants' ) ) wp_die( 'Not allowed.', 403 );
			$doc = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE id = %d", absint( $_REQUEST['doc'] ?? 0 ) ) );
			if ( $doc && ( $p = bmw_doc_path( $doc ) ) ) { wp_delete_file( $p ); }
			if ( $doc ) { $wpdb->delete( $wpdb->prefix . 'bmw_documents', [ 'id' => $doc->id ] ); bmw_audit( 'document_deleted', 'participant', $id, $doc->document_type ); }
			$msg[1] = 'Document deleted.'; break;
		case 'delete':
			if ( ! current_user_can( 'bmw_delete_participants' ) ) wp_die( 'Not allowed.', 403 );
			bmw_delete_participant_record( $id );
			$dest = bmw_url(); $msg[1] = 'Participant deleted.'; break;
		default: wp_die( 'Unknown action.' );
	}
	set_transient( 'bmw_notice_' . get_current_user_id(), $msg, 120 );
	wp_safe_redirect( $dest ); exit;
} );

add_action( 'admin_post_bmw_bulk_delete_participants', function () {
	global $wpdb;
	check_admin_referer( 'bmw_bulk_delete_participants' );
	if ( ! current_user_can( 'bmw_delete_participants' ) ) wp_die( 'Not allowed.', 403 );
	$ids = array_unique( array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) ) );
	if ( ! $ids ) {
		set_transient( 'bmw_notice_' . get_current_user_id(), [ 'error', 'Select at least one participant.' ], 120 );
		wp_safe_redirect( bmw_url() ); exit;
	}
	$deleted = 0;
	$wpdb->query( 'START TRANSACTION' );
	foreach ( $ids as $id ) {
		if ( ! bmw_participant( $id ) ) continue;
		bmw_delete_participant_record( $id );
		$deleted++;
	}
	$wpdb->query( 'COMMIT' );
	if ( $deleted ) bmw_audit( 'participants_bulk_deleted', 'participant', 0, (string) $deleted );
	$notice = $deleted ? [ 'success', sprintf( '%d participant(s) deleted.', $deleted ) ] : [ 'error', 'No valid participants selected.' ];
	set_transient( 'bmw_notice_' . get_current_user_id(), $notice, 120 );
	wp_safe_redirect( bmw_url() ); exit;
} );

function bmw_action_url( $op, $id, $extra = [] ) {
	return wp_nonce_url( add_query_arg( [ 'action' => 'bmw_participant_action', 'op' => $op, 'id' => $id ] + $extra, admin_url( 'admin-post.php' ) ), "bmw_pa_{$op}_{$id}" );
}

/* ---------- Query + export ---------- */
function bmw_query_args( $src ) {
	global $wpdb; $w = [ '1=1' ]; $a = [];
	if ( ! empty( $src['s'] ) ) { $like = '%' . $wpdb->esc_like( sanitize_text_field( wp_unslash( $src['s'] ) ) ) . '%';
		$w[] = '(full_name LIKE %s OR registration_id LIKE %s OR bib_number LIKE %s OR mobile_number LIKE %s)'; array_push( $a, $like, $like, $like, $like ); }
	foreach ( [ 'race_category','gender','registration_status','payment_status' ] as $k )
		if ( ! empty( $src[ $k ] ) ) { $w[] = "$k = %s"; $a[] = sanitize_text_field( wp_unslash( $src[ $k ] ) ); }
	if ( ! empty( $src['age_min'] ) ) { $w[] = 'age >= %d'; $a[] = absint( $src['age_min'] ); }
	if ( ! empty( $src['age_max'] ) ) { $w[] = 'age <= %d'; $a[] = absint( $src['age_max'] ); }
	return [ implode( ' AND ', $w ), $a ];
}

function bmw_csv_cell( $v ) { $v = (string) $v; return ( $v !== '' && strpos( '=+-@', $v[0] ) !== false ) ? "'" . $v : $v; }

/* ---------- Screens ---------- */
function bmw_notices() {
	if ( $n = get_transient( 'bmw_notice_' . get_current_user_id() ) ) {
		delete_transient( 'bmw_notice_' . get_current_user_id() );
		$cls = [ 'success' => 'alert-success', 'warn' => 'alert-warning', 'error' => 'alert-danger' ][ $n[0] ] ?? 'alert-info';
		echo '<div class="alert ' . esc_attr( $cls ) . ' alert-dismissible fade show" role="alert"><p class="mb-0">' . esc_html( $n[1] ) . '</p><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
	}
}

function bmw_mask( $v ) { $v = (string) $v; return strlen( $v ) > 4 ? str_repeat( '•', strlen( $v ) - 4 ) . substr( $v, -4 ) : $v; }

function bmw_page_participants() {
	if ( ! current_user_can( 'bmw_view_participants' ) ) wp_die( 'Not allowed.', 403 );
	echo '<div class="wrap">'; bmw_notices();
	switch ( sanitize_key( $_GET['action'] ?? 'list' ) ) {
		case 'add': if ( current_user_can( 'bmw_add_participants' ) ) bmw_screen_form( 0 ); break;
		case 'edit': if ( current_user_can( 'bmw_edit_participants' ) ) bmw_screen_form( absint( $_GET['id'] ?? 0 ) ); break;
		case 'view': bmw_screen_view( absint( $_GET['id'] ?? 0 ) ); break;
		default: bmw_screen_list();
	}
	echo '</div>';
}

function bmw_screen_list() {
	global $wpdb; $t = $wpdb->prefix . 'bmw_participants';
	[ $where, $args ] = bmw_query_args( $_GET );
	$per = 20; $paged = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $where", $args ) : "SELECT COUNT(*) FROM $t WHERE $where" );
	$sql = "SELECT p.*, (SELECT COUNT(*) FROM {$wpdb->prefix}bmw_documents d WHERE d.participant_id = p.id AND d.document_type = 'scanned_form') AS has_form,
		(SELECT receipt_number FROM {$wpdb->prefix}bmw_receipts rc WHERE rc.participant_id = p.id ORDER BY rc.id DESC LIMIT 1) AS receipt_no
		FROM $t p WHERE $where ORDER BY p.id DESC LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, [ $per, ( $paged - 1 ) * $per ] ) ) );
	$g = fn( $k ) => esc_attr( wp_unslash( $_GET[ $k ] ?? '' ) );
	$actions = current_user_can( 'bmw_add_participants' ) ? '<a class="btn btn-light" href="' . esc_url( bmw_url( [ 'action' => 'add' ] ) ) . '">+ Add participant</a>' : '';
	bmw_admin_header( 'Participants', 'Search, filter and manage event registrations.', $actions );
	echo '<form method="get" class="bmw-admin-filter mb-3"><input type="hidden" name="page" value="' . BMW_PAGE . '">';
	echo '<input type="search" class="form-control" name="s" placeholder="Name, Registration ID, BIB or mobile" value="' . $g( 's' ) . '"> ';
	$sel = function ( $name, $label, $opts ) { echo '<select class="form-select" name="' . $name . '"><option value="">' . esc_html( $label ) . '</option>';
		foreach ( $opts as $v => $l ) echo '<option value="' . esc_attr( $v ) . '"' . selected( $_GET[ $name ] ?? '', $v, false ) . '>' . esc_html( $l ) . '</option>'; echo '</select> '; };
	$cats = wp_list_pluck( bmw_categories(), 'name' );
	$sel( 'race_category', 'All categories', array_combine( $cats, $cats ) ?: [] );
	$sel( 'gender', 'Any gender', [ 'Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other' ] );
	$sel( 'registration_status', 'Any status', bmw_statuses() ); $sel( 'payment_status', 'Any payment', bmw_pay_statuses() );
	echo 'Age <input type="number" name="age_min" value="' . $g( 'age_min' ) . '" class="form-control" placeholder="min"> to <input type="number" name="age_max" value="' . $g( 'age_max' ) . '" class="form-control" placeholder="max"> ';
	echo '<button class="btn btn-outline-secondary">Filter</button> ';
	if ( current_user_can( 'bmw_export_data' ) ) foreach ( [ 'csv' => 'Export CSV', 'xlsx' => 'Export Excel', 'print' => 'Print / PDF' ] as $fm => $fl )
		echo '<a class="btn btn-outline-secondary" target="' . ( 'print' === $fm ? '_blank' : '_self' ) . '" href="' . esc_url( wp_nonce_url( add_query_arg( array_merge( $_GET, [ 'action' => 'bmw_export', 'format' => $fm ] ), admin_url( 'admin-post.php' ) ), 'bmw_export' ) ) . '">' . esc_html( $fl ) . '</a> ';
	echo '</form><p>' . (int) $total . ' participant(s)</p>';
	$can_bulk_delete = current_user_can( 'bmw_delete_participants' ) && ! empty( $rows );
	if ( $can_bulk_delete ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="bmw-bulk-delete-form" onsubmit="return confirm(\'Delete the selected participants and all their documents? This cannot be undone.\');">';
		wp_nonce_field( 'bmw_bulk_delete_participants' );
		echo '<input type="hidden" name="action" value="bmw_bulk_delete_participants"><div class="d-flex flex-wrap gap-2 mb-3"><button type="submit" class="btn btn-danger">Bulk delete selected</button></div>';
	}
	echo '<table class="widefat striped table table-hover align-middle"><thead><tr>';
	if ( $can_bulk_delete ) echo '<th><input type="checkbox" class="form-check-input" id="bmw-select-all" aria-label="Select all participants on this page"></th>';
	echo '<th>Registration ID</th><th>BIB</th><th>Name</th><th>Mobile</th><th>Age</th><th>Gender</th><th>Category</th><th>Status</th><th>Payment</th><th>Form</th><th>Receipt</th><th>Actions</th></tr></thead><tbody>';
	if ( ! $rows ) echo '<tr><td colspan="' . ( $can_bulk_delete ? 13 : 12 ) . '">No participants found. Add the first one from a signed paper form.</td></tr>';
	foreach ( $rows as $r ) {
		$v = bmw_url( [ 'action' => 'view', 'id' => $r->id ] );
		echo '<tr>';
		if ( $can_bulk_delete ) echo '<td><input type="checkbox" class="form-check-input bmw-participant-select" name="ids[]" value="' . (int) $r->id . '" aria-label="Select ' . esc_attr( $r->full_name ) . '"></td>';
		echo '<td><a href="' . esc_url( $v ) . '">' . esc_html( $r->registration_id ) . '</a></td><td>' . esc_html( $r->bib_number ) . '</td><td>' . esc_html( $r->full_name ) . '</td><td>' . esc_html( $r->mobile_number ) . '</td><td>' . esc_html( $r->age ) . '</td><td>' . esc_html( $r->gender ) . '</td><td>' . esc_html( $r->race_category ) . '</td>';
		echo '<td>' . bmw_admin_badge( bmw_statuses()[ $r->registration_status ] ?? $r->registration_status, $r->registration_status ) . '</td><td>' . bmw_admin_badge( bmw_pay_statuses()[ $r->payment_status ] ?? $r->payment_status, $r->payment_status ) . '</td><td>' . ( $r->has_form ? 'Yes' : 'No' ) . '</td><td>' . ( $r->receipt_no ? esc_html( $r->receipt_no ) : '—' ) . '</td><td>';
		echo '<a href="' . esc_url( $v ) . '">View</a>';
		if ( current_user_can( 'bmw_generate_receipts' ) ) echo ' | <a target="_blank" href="' . esc_url( bmw_receipt_url( $r->id ) ) . '">Receipt</a>';
		if ( current_user_can( 'bmw_edit_participants' ) ) echo ' | <a href="' . esc_url( bmw_url( [ 'action' => 'edit', 'id' => $r->id ] ) ) . '">Edit</a>';
		if ( current_user_can( 'bmw_delete_participants' ) ) echo ' | <a href="' . esc_url( bmw_action_url( 'delete', $r->id ) ) . '" onclick="return confirm(\'Delete this participant and all their documents? This cannot be undone.\')">Delete</a>';
		echo '</td></tr>';
	}
	echo '</tbody></table>';
	if ( $can_bulk_delete ) echo '</form>';
	echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( [ 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => max( 1, (int) ceil( $total / $per ) ) ] ) ) . '</div></div>';
}

function bmw_screen_form( $id ) {
	$cur = $id ? bmw_participant( $id ) : [];
	if ( $id && ! $cur ) { echo '<p>Participant not found.</p>'; return; }
	$tr = get_transient( 'bmw_form_' . get_current_user_id() );
	if ( $tr ) { delete_transient( 'bmw_form_' . get_current_user_id() ); $cur = array_merge( $cur, array_filter( $tr['data'], fn( $v ) => null !== $v ) ); foreach ( $tr['errors'] as $e ) echo '<div class="alert alert-danger"><p class="mb-0">' . esc_html( $e ) . '</p></div>'; }
	$back = '<a class="btn btn-outline-light" href="' . esc_url( bmw_url() ) . '">Back to participants</a>';
	bmw_admin_header( $id ? 'Edit participant' : 'Add participant', $id ? 'Update registration, guardian and payment details.' : 'Create a registration from a signed paper form.', $back );
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_save_participant"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'bmw_save_' . $id );
	echo '<div class="card bmw-admin-card"><div class="card-body">';
	$row = function ( $k, $f ) use ( $cur ) {
		$v = $cur[ $k ] ?? ''; $n = esc_attr( $k ); $req = $f[3] ? ' required' : '';
		echo '<tr><th><label for="' . $n . '">' . esc_html( $f[0] ) . ( $f[3] ? ' *' : '' ) . '</label></th><td>';
		if ( 'select' === $f[1] ) { echo '<select class="form-select" name="' . $n . '" id="' . $n . '"' . $req . '><option value="">Select</option>'; foreach ( $f[4] as $o ) echo '<option' . selected( $v, $o, false ) . '>' . esc_html( $o ) . '</option>'; echo '</select>'; }
		elseif ( 'textarea' === $f[1] ) echo '<textarea name="' . $n . '" id="' . $n . '" rows="3" class="form-control">' . esc_textarea( $v ) . '</textarea>';
		elseif ( 'checkbox' === $f[1] ) echo '<label><input type="checkbox" class="form-check-input" name="' . $n . '" id="' . $n . '" value="1"' . checked( $v, 1, false ) . '> Yes</label>';
		else echo '<input class="form-control" type="' . esc_attr( $f[1] ) . '" name="' . $n . '" id="' . $n . '" value="' . esc_attr( $v ) . '"' . $req . '>';
		if ( 'date_of_birth' === $k ) echo ' <strong id="bmw-age"></strong>';
		echo '</td></tr>';
	};
	echo '<h2>Participant</h2><table class="form-table">';
	foreach ( bmw_fields() as $k => $f ) if ( 'p' === $f[2] ) $row( $k, $f );
	echo '</table><h2>Guardian <small>(required under 18)</small></h2><table class="form-table" id="bmw-guardian">';
	foreach ( bmw_fields() as $k => $f ) if ( 'g' === $f[2] ) $row( $k, $f );
	echo '</table><h2>Registration</h2><table class="form-table">';
	echo '<tr><th><label for="bib_number">BIB number</label></th><td><input class="form-control" name="bib_number" id="bib_number" value="' . esc_attr( $cur['bib_number'] ?? '' ) . '"><p class="description">Leave blank to assign the next BIB automatically.</p></td></tr>';
	echo '<tr><th><label for="registration_fee">Registration fee</label></th><td><input type="number" step="0.01" class="form-control" name="registration_fee" id="registration_fee" value="' . esc_attr( $cur['registration_fee'] ?? '' ) . '"><p class="description">Blank uses the category or default fee.</p></td></tr>';
	foreach ( [ 'registration_status' => [ 'Registration status', bmw_statuses() ], 'payment_status' => [ 'Payment status', bmw_pay_statuses() ] ] as $k => [ $l, $o ] ) {
		if ( 'registration_status' === $k && ! current_user_can( 'bmw_approve_participants' ) ) continue;
		$value = $cur[ $k ] ?? ( 'payment_status' === $k ? ( bmw_get( 'default_payment_status', 'unpaid' ) ?: 'unpaid' ) : '' );
		echo '<tr><th>' . esc_html( $l ) . '</th><td><select class="form-select" name="' . $k . '">'; foreach ( $o as $v => $lab ) echo '<option value="' . esc_attr( $v ) . '"' . selected( $value, $v, false ) . '>' . esc_html( $lab ) . '</option>'; echo '</select></td></tr>';
	}
	echo '<tr><th><label for="admin_remarks">Admin remarks</label></th><td><textarea class="form-control" rows="3" name="admin_remarks" id="admin_remarks">' . esc_textarea( $cur['admin_remarks'] ?? '' ) . '</textarea></td></tr></table>';
	if ( current_user_can( 'bmw_upload_documents' ) ) {
		echo '<h2>Documents</h2><p>PDF, JPG, JPEG or PNG, up to ' . esc_html( size_format( bmw_max_upload() ) ) . ' each. Earlier uploads are kept.</p><table class="form-table">';
		foreach ( bmw_doc_types() as $k => $l ) echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="file" class="bmw-file" name="doc_' . $k . ( 'additional' === $k ? '[]" multiple' : '"' ) . ' accept=".pdf,.jpg,.jpeg,.png"><div class="bmw-prev"></div></td></tr>';
		echo '</table>';
	}
	echo '<div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">Save participant</button> <a class="btn btn-outline-secondary" href="' . esc_url( bmw_url() ) . '">Cancel</a></div></div></div></form>';
	?>
	<script>
	(function(){
	  var dob=document.getElementById('date_of_birth'),out=document.getElementById('bmw-age'),ev=<?php echo wp_json_encode( bmw_get( 'event_date' ) ?: '' ); ?>;
	  function age(){ if(!dob.value){out.textContent='';return;} var b=new Date(dob.value),o=ev?new Date(ev):new Date(),a=o.getFullYear()-b.getFullYear(),m=o.getMonth()-b.getMonth();
	    if(m<0||(m===0&&o.getDate()<b.getDate()))a--; out.textContent='Age '+a+(ev?' on event day':'')+(a<18?' (minor: guardian details required)':''); }
	  dob.addEventListener('input',age);age();
	  document.querySelectorAll('.bmw-file').forEach(function(i){i.addEventListener('change',function(){
	    var p=i.nextElementSibling;p.textContent='';Array.prototype.forEach.call(i.files,function(f){
	      if(f.size><?php echo (int) bmw_max_upload(); ?>){p.insertAdjacentHTML('beforeend','<p style="color:#b32d2e"></p>');p.lastChild.textContent=f.name+' is too large.';return;}
	      if(f.type.indexOf('image/')===0){var im=document.createElement('img');im.style.cssText='max-height:90px;margin:4px 6px 0 0';im.src=URL.createObjectURL(f);p.appendChild(im);}
	      else{var s=document.createElement('span');s.textContent=f.name+' ';p.appendChild(s);}});});});
	})();
	</script>
	<?php
}

function bmw_screen_view( $id ) {
	global $wpdb;
	$p = bmw_participant( $id );
	if ( ! $p ) { echo '<p>Participant not found.</p>'; return; }
	$actions = '<a class="btn btn-outline-light" href="' . esc_url( bmw_url() ) . '">All participants</a>';
	if ( current_user_can( 'bmw_edit_participants' ) ) $actions .= ' <a class="btn btn-light" href="' . esc_url( bmw_url( [ 'action' => 'edit', 'id' => $id ] ) ) . '">Edit</a>';
	if ( current_user_can( 'bmw_generate_receipts' ) ) $actions .= ' <a class="btn btn-outline-light" target="_blank" href="' . esc_url( bmw_receipt_url( $id ) ) . '">Receipt (print / PDF)</a>';
	if ( current_user_can( 'bmw_approve_participants' ) ) $actions .= ' <a class="btn btn-light" href="' . esc_url( bmw_action_url( 'approve', $id ) ) . '">Approve</a> <a class="btn btn-outline-light" href="' . esc_url( bmw_action_url( 'reject', $id ) ) . '">Reject</a>';
	bmw_admin_header( $p['full_name'], $p['registration_id'], $actions );
	echo '<div class="d-flex flex-wrap gap-2 mb-3">' . bmw_admin_badge( bmw_statuses()[ $p['registration_status'] ] ?? $p['registration_status'], $p['registration_status'] ) . bmw_admin_badge( bmw_pay_statuses()[ $p['payment_status'] ] ?? $p['payment_status'], $p['payment_status'] ) . '</div>';
	echo '<table class="widefat striped table table-hover align-middle"><tbody>';
	$show = bmw_fields();
	foreach ( [ 'registration_id' => 'Registration ID', 'bib_number' => 'BIB number', 'registration_status' => 'Status', 'payment_status' => 'Payment', 'registration_fee' => 'Fee' ] as $k => $l )
		echo '<tr><th>' . esc_html( $l ) . '</th><td>' . esc_html( $p[ $k ] ) . '</td></tr>';
	foreach ( $show as $k => $f ) {
		$v = $p[ $k ]; if ( 'checkbox' === $f[1] ) $v = $v ? 'Yes' : 'No';
		if ( 'government_id_number' === $k || 'guardian_id_number' === $k ) $v = current_user_can( 'bmw_view_documents' ) ? $v : bmw_mask( $v );
		if ( 'medical_conditions' === $k && ! current_user_can( 'bmw_view_documents' ) ) $v = $v ? 'Recorded (restricted)' : '';
		echo '<tr><th>' . esc_html( $f[0] ) . '</th><td>' . nl2br( esc_html( (string) $v ) ) . '</td></tr>';
	}
	echo '<tr><th>Age</th><td>' . esc_html( $p['age'] ) . '</td></tr><tr><th>Remarks</th><td>' . nl2br( esc_html( (string) $p['admin_remarks'] ) ) . '</td></tr></tbody></table>';
	if ( current_user_can( 'bmw_edit_participants' ) ) {
		echo '<h2>Assign BIB</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_participant_action"><input type="hidden" name="op" value="set_bib"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( "bmw_pa_set_bib_{$id}" ); echo '<input class="form-control" name="bib_number" value="' . esc_attr( $p['bib_number'] ) . '"> <button class="btn btn-outline-secondary">Save BIB</button></form>';
	}
	echo '<h2>Payment</h2>';
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_payments WHERE participant_id = %d ORDER BY id DESC", $id ) ) as $y )
		echo '<p>' . esc_html( trim( $y->paid_at . ' ' . ucfirst( $y->status ) . ' ' . ( null !== $y->amount ? '₹' . $y->amount : '' ) . ' ' . $y->method . ' ' . $y->transaction_id ) ) . '</p>';
	if ( current_user_can( 'bmw_edit_participants' ) ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_record_payment"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( 'bmw_pay_' . $id );
		echo '<select class="form-select" name="status">'; foreach ( bmw_pay_statuses() as $v => $l ) echo '<option value="' . esc_attr( $v ) . '"' . selected( $p['payment_status'], $v, false ) . '>' . esc_html( $l ) . '</option>'; echo '</select> ';
		echo '<input type="number" step="0.01" min="0" name="amount" placeholder="Amount" value="' . esc_attr( $p['registration_fee'] ) . '" class="form-control"> <select class="form-select" name="method"><option value="">Method</option>';
		foreach ( bmw_pay_methods() as $m ) echo '<option>' . esc_html( $m ) . '</option>'; echo '</select> <input class="form-control" name="transaction_id" placeholder="Transaction ID"> <button class="btn btn-outline-secondary">Record payment</button></form>';
	}
	echo '<h2>Documents</h2>';
	$docs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d ORDER BY id", $id ) );
	if ( ! $docs ) echo '<p>No documents uploaded.</p>'; else {
		echo '<table class="widefat striped table table-hover align-middle"><thead><tr><th>Type</th><th>File</th><th>Size</th><th>Uploaded</th><th></th></tr></thead><tbody>';
		foreach ( $docs as $d ) {
			echo '<tr><td>' . esc_html( bmw_doc_types()[ $d->document_type ] ?? $d->document_type ) . '</td><td>';
			echo current_user_can( 'bmw_view_documents' ) ? '<a target="_blank" href="' . esc_url( bmw_doc_link( $d->id ) ) . '">' . esc_html( $d->original_filename ) . '</a>' : esc_html( $d->original_filename ) . ' (restricted)';
			echo '</td><td>' . esc_html( size_format( $d->file_size ) ) . '</td><td>' . esc_html( $d->created_at ) . '</td><td>';
			if ( current_user_can( 'bmw_delete_participants' ) ) echo '<a href="' . esc_url( bmw_action_url( 'delete_doc', $id, [ 'doc' => $d->id ] ) ) . '" onclick="return confirm(\'Delete this document permanently?\')">Delete</a>';
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/* ---------- BIB list ---------- */
function bmw_page_bibs() {
	if ( ! current_user_can( 'bmw_view_participants' ) ) wp_die( 'Not allowed.', 403 );
	global $wpdb; $s = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ); $t = $wpdb->prefix . 'bmw_participants';
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT bib_number, registration_id, full_name, race_category FROM $t WHERE bib_number IS NOT NULL AND bib_number LIKE %s ORDER BY bib_number", '%' . $wpdb->esc_like( $s ) . '%' ) );
	echo '<div class="wrap">';
	bmw_admin_header( 'BIB management', 'Review assigned numbers and export the event BIB list.' );
	echo '<form method="get" class="bmw-admin-filter mb-3"><input type="hidden" name="page" value="bmw-bib-management"><input type="search" class="form-control" name="s" placeholder="Search BIB" value="' . esc_attr( $s ) . '"> <button class="btn btn-primary">Search</button> ';
	echo '<button type="button" class="btn btn-outline-secondary" onclick="window.print()">Print list</button> ';
	if ( current_user_can( 'bmw_export_data' ) ) echo '<a class="btn btn-outline-secondary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bmw_export&type=bibs&format=csv' ), 'bmw_export' ) ) . '">Export CSV</a> <a class="btn btn-outline-secondary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bmw_export&type=bibs&format=xlsx' ), 'bmw_export' ) ) . '">Export Excel</a>';
	echo '</form><p class="text-muted">Assign or change a BIB from the participant page.</p>';
	bmw_admin_card_start( 'Assigned BIBs' );
	echo '<table class="widefat striped table table-hover align-middle"><thead><tr><th>BIB</th><th>Registration ID</th><th>Name</th><th>Category</th></tr></thead><tbody>';
	foreach ( $rows as $r ) echo '<tr><td>' . esc_html( $r->bib_number ) . '</td><td>' . esc_html( $r->registration_id ) . '</td><td>' . esc_html( $r->full_name ) . '</td><td>' . esc_html( $r->race_category ) . '</td></tr>';
	if ( ! $rows ) echo '<tr><td colspan="4">No BIB numbers assigned yet.</td></tr>';
	echo '</tbody></table>';
	bmw_admin_card_end();
	echo '</div>';
}
