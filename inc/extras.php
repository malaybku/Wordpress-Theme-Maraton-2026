<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Email settings and notifications ---------- */
function bmw_email_opts() {
	return wp_parse_args( get_option( 'bmw_email', [] ), [ 'from_name' => get_bloginfo( 'name' ), 'from_email' => '', 'notify_admin' => 0, 'admin_to' => get_option( 'admin_email' ), 'notify_participant' => 0 ] );
}

function bmw_send( $to, $subject, $body ) {
	$o = bmw_email_opts(); $h = [ 'Content-Type: text/plain; charset=UTF-8' ];
	if ( is_email( $o['from_email'] ) ) $h[] = 'From: ' . wp_specialchars_decode( $o['from_name'], ENT_QUOTES ) . ' <' . $o['from_email'] . '>';
	return wp_mail( $to, $subject, $body, $h );
}

add_action( 'bmw_participant_created', function ( $id ) {
	$o = bmw_email_opts(); $p = bmw_participant( $id ); if ( ! $p ) return;
	if ( $o['notify_admin'] && is_email( $o['admin_to'] ) )
		bmw_send( $o['admin_to'], '[' . bmw_get( 'event_name' ) . '] New registration ' . $p['registration_id'], "Registration ID: {$p['registration_id']}\nBIB: {$p['bib_number']}\nName: {$p['full_name']}\nCategory: {$p['race_category']}\nEntered by: " . wp_get_current_user()->display_name );
	if ( $o['notify_participant'] && is_email( $p['email'] ) )
		bmw_send( $p['email'], bmw_get( 'event_name' ) . ' registration confirmed', "Dear {$p['full_name']},\n\nYour registration for " . bmw_get( 'event_name' ) . " has been recorded.\n\nRegistration ID: {$p['registration_id']}\nBIB number: {$p['bib_number']}\nCategory: {$p['race_category']}\n\nSign in to edit: " . bmw_page_url( 'admin-login' ) . "\n\n" . bmw_get( 'organizer' ) );
} );

add_action( 'admin_post_bmw_save_email', function () {
	check_admin_referer( 'bmw_save_email' );
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.', 403 );
	update_option( 'bmw_email', [ 'from_name' => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ), 'from_email' => sanitize_email( wp_unslash( $_POST['from_email'] ?? '' ) ),
		'notify_admin' => empty( $_POST['notify_admin'] ) ? 0 : 1, 'admin_to' => sanitize_email( wp_unslash( $_POST['admin_to'] ?? '' ) ), 'notify_participant' => empty( $_POST['notify_participant'] ) ? 0 : 1 ] );
	$msg = 'Email settings saved.';
	if ( ! empty( $_POST['test'] ) ) $msg .= bmw_send( wp_get_current_user()->user_email, 'Test email from ' . bmw_get( 'event_name' ), 'This is a test email.' ) ? ' Test email sent to your account address.' : ' The test email could not be sent; check your site mail setup.';
	set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', $msg ], 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bmw-email-settings' ) ); exit;
} );

function bmw_page_email() {
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.', 403 );
	$o = bmw_email_opts(); echo '<div class="wrap">'; bmw_notices();
	bmw_admin_header( 'Email settings', 'Configure organizer notifications and participant confirmations.' );
	echo '<div class="card bmw-admin-card"><div class="card-body"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_save_email">'; wp_nonce_field( 'bmw_save_email' );
	echo '<table class="form-table"><tr><th>From name</th><td><input class="form-control" name="from_name" value="' . esc_attr( $o['from_name'] ) . '"></td></tr>';
	echo '<tr><th>From email</th><td><input class="form-control" type="email" name="from_email" value="' . esc_attr( $o['from_email'] ) . '"><p class="description">Use an address on your own domain for reliable delivery.</p></td></tr>';
	echo '<tr><th>Notify organizers</th><td><label><input type="checkbox" class="form-check-input" name="notify_admin" value="1"' . checked( $o['notify_admin'], 1, false ) . '> Email on each new participant</label> to <input type="email" class="form-control" name="admin_to" value="' . esc_attr( $o['admin_to'] ) . '"></td></tr>';
	echo '<tr><th>Confirm to participant</th><td><label><input type="checkbox" class="form-check-input" name="notify_participant" value="1"' . checked( $o['notify_participant'], 1, false ) . '> Send ID and BIB to the participant if an email was entered</label></td></tr></table>';
	echo '<p><button class="btn btn-primary">Save</button> <button class="btn btn-outline-secondary" name="test" value="1">Save and send test email</button></p></form></div></div></div>';
}

/* ---------- Theme settings (colors, animation) ---------- */
function bmw_theme_opts() { return wp_parse_args( get_option( 'bmw_theme', [] ), [ 'red' => '#E31E24', 'green' => '#62C52B', 'blue' => '#182EAB', 'navy' => '#101828', 'logo_width' => 44, 'animations' => 1 ] ); }

// Colors chosen in Theme Settings are attached after main.css so they override its defaults.
add_action( 'wp_enqueue_scripts', function () {
	$o = bmw_theme_opts();
	$logo_width = min( 200, max( 16, (int) $o['logo_width'] ) );
	wp_add_inline_style( 'bmw-main', ':root{--red:' . esc_html( $o['red'] ) . ';--green:' . esc_html( $o['green'] ) . ';--blue:' . esc_html( $o['blue'] ) . ';--navy:' . esc_html( $o['navy'] ) . ';--ink:' . esc_html( $o['navy'] ) . ';--bmw-logo-width:' . $logo_width . 'px}' );
}, 20 );
add_action( 'wp_head', function () {
	if ( $fav = (int) bmw_get( 'favicon_id' ) ) if ( $u = wp_get_attachment_image_url( $fav, 'full' ) ) echo '<link rel="icon" href="' . esc_url( $u ) . '">' . "\n";
}, 5 );
add_filter( 'body_class', function ( $c ) { if ( ! bmw_theme_opts()['animations'] ) $c[] = 'no-anim'; return $c; } );

add_action( 'admin_post_bmw_save_theme', function () {
	check_admin_referer( 'bmw_save_theme' );
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.', 403 );
	$d = bmw_theme_opts(); $o = [];
	foreach ( [ 'red','green','blue','navy' ] as $k ) $o[ $k ] = sanitize_hex_color( wp_unslash( $_POST[ $k ] ?? '' ) ) ?: $d[ $k ];
	$o['animations'] = empty( $_POST['animations'] ) ? 0 : 1;
	$o['logo_width'] = min( 200, max( 16, absint( wp_unslash( $_POST['logo_width'] ?? $d['logo_width'] ) ) ) );
	update_option( 'bmw_theme', $o );
	set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', 'Theme settings saved.' ], 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=bmw-theme-settings' ) ); exit;
} );

function bmw_page_theme() {
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.', 403 );
	$o = bmw_theme_opts(); echo '<div class="wrap">'; bmw_notices();
	bmw_admin_header( 'Theme settings', 'Customize the public color palette, logo width and animation preference.' );
	echo '<p class="text-muted">Logo image upload is in Event Settings. Logo width controls the header and footer display.</p><div class="card bmw-admin-card"><div class="card-body"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_save_theme">'; wp_nonce_field( 'bmw_save_theme' );
	echo '<table class="form-table">';
	foreach ( [ 'red' => 'Primary (red)', 'blue' => 'Secondary (blue)', 'green' => 'Accent (green)', 'navy' => 'Dark (navy)' ] as $k => $l ) echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="color" name="' . $k . '" value="' . esc_attr( $o[ $k ] ) . '"></td></tr>';
	echo '<tr><th>Logo width</th><td><input type="number" class="form-control" name="logo_width" value="' . esc_attr( $o['logo_width'] ) . '" min="16" max="200" step="1" style="max-width:180px"><p class="description">Header and footer logo width in pixels.</p></td></tr>';
	echo '<tr><th>Animations</th><td><label><input type="checkbox" class="form-check-input" name="animations" value="1"' . checked( $o['animations'], 1, false ) . '> Enable animations</label></td></tr></table><p><button class="btn btn-primary">Save</button></p></form></div></div></div>';
}

/* ---------- Registration forms page ---------- */
function bmw_page_forms() {
	if ( ! current_user_can( 'bmw_view_participants' ) ) wp_die( 'Not allowed.', 403 );
	echo '<div class="wrap">';
	bmw_admin_header( 'Registration forms', 'Manage the documents available on the public registration page.' );
	echo '<p class="text-muted">Upload or replace these files in Event Settings.</p><div class="card bmw-admin-card"><div class="card-body"><ul class="bmw-admin-list">';
	foreach ( [ 'form_docx_id' => 'DOCX form', 'form_pdf_id' => 'PDF form' ] as $k => $l ) { $u = (int) bmw_get( $k ) ? wp_get_attachment_url( (int) bmw_get( $k ) ) : '';
		echo '<li>' . esc_html( $l ) . ': ' . ( $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( basename( $u ) ) . '</a>' : 'not uploaded' ) . '</li>'; }
	echo '</ul><p><a class="btn btn-primary" href="' . esc_url( admin_url( 'admin.php?page=bmw-settings' ) ) . '">Open Event Settings</a> <a class="btn btn-outline-secondary" href="' . esc_url( bmw_anchor( 'registration' ) ) . '" target="_blank">View public page</a></p></div></div></div>';
}

/* ---------- User roles page ---------- */
function bmw_page_roles() {
	if ( ! current_user_can( 'bmw_manage_all' ) ) wp_die( 'Not allowed.', 403 );
	$users = get_users( [ 'role__in' => [ 'administrator', 'bmw_super_admin', 'bmw_event_manager', 'bmw_registration_operator', 'bmw_participant' ] ] );
	echo '<div class="wrap">';
	bmw_admin_header( 'User roles', 'Manage staff and participant access.' );
	echo '<p class="text-muted">Create users and choose a role in <a href="' . esc_url( admin_url( 'user-new.php' ) ) . '">Users</a>. Roles: BMW Super Admin (everything), BMW Event Manager (participants, approvals, settings, route, gallery, reports, exports), BMW Registration Operator (add and edit participants, upload documents, receipts; cannot view stored documents), BMW Participant (mobile-number login/registration and self-service form).</p>';
	bmw_admin_card_start( 'BMW users' );
	echo '<table class="widefat striped table table-hover align-middle"><thead><tr><th>User</th><th>Email / mobile</th><th>Role</th></tr></thead><tbody>';
	foreach ( $users as $u ) echo '<tr><td><a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a></td><td>' . esc_html( get_user_meta( $u->ID, 'bmw_mobile_number', true ) ?: $u->user_email ) . '</td><td>' . esc_html( implode( ', ', array_map( fn( $r ) => translate_user_role( wp_roles()->roles[ $r ]['name'] ?? $r ), $u->roles ) ) ) . '</td></tr>';
	echo '</tbody></table>';
	bmw_admin_card_end();
	echo '</div>';
}
