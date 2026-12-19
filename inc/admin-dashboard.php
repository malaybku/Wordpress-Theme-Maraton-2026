<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'BMW Marathon', 'BMW MARATHON', 'bmw_view_participants', 'bmw-dashboard', 'bmw_page_dashboard', 'dashicons-awards', 30 );
	add_submenu_page( 'bmw-dashboard', 'Dashboard', 'Dashboard', 'bmw_view_participants', 'bmw-dashboard', 'bmw_page_dashboard' );
	add_submenu_page( 'bmw-dashboard', 'Event Settings', 'Event Settings', 'bmw_manage_settings', 'bmw-settings', 'bmw_page_settings' );
	add_submenu_page( 'bmw-dashboard', 'Participants', 'Participant Management', 'bmw_view_participants', BMW_PAGE, 'bmw_page_participants' );
	add_submenu_page( 'bmw-dashboard', 'Uploaded Documents', 'Uploaded Documents', 'bmw_view_documents', 'bmw-documents', 'bmw_page_documents' );
	add_submenu_page( 'bmw-dashboard', 'BIB Management', 'BIB Management', 'bmw_view_participants', 'bmw-bib-management', 'bmw_page_bibs' );
	add_submenu_page( 'bmw-dashboard', 'Receipts', 'Receipts', 'bmw_generate_receipts', 'bmw-receipts', 'bmw_page_receipts' );
	add_submenu_page( 'bmw-dashboard', 'Payments', 'Payments', 'bmw_view_participants', 'bmw-payments', 'bmw_page_payments' );
	add_submenu_page( 'bmw-dashboard', 'Marathon Route', 'Marathon Route', 'bmw_manage_routes', 'bmw-route', 'bmw_page_route' );
	foreach ( [
		[ 'Registration Forms', 'bmw_view_participants', 'bmw-registration-forms', 'bmw_page_forms' ],
		[ 'Gallery', 'bmw_manage_gallery', 'bmw-gallery', 'bmw_page_gallery' ],
		[ 'Reports', 'bmw_view_reports', 'bmw-reports', 'bmw_page_reports' ],
		[ 'Email Settings', 'bmw_manage_settings', 'bmw-email-settings', 'bmw_page_email' ],
		[ 'Backup & Export', 'bmw_manage_all', 'bmw-backup-export', 'bmw_page_backup' ],
		[ 'User Roles', 'bmw_manage_all', 'bmw-user-roles', 'bmw_page_roles' ],
		[ 'Theme Settings', 'bmw_manage_settings', 'bmw-theme-settings', 'bmw_page_theme' ],
	] as [ $label, $cap, $slug, $cb ] ) add_submenu_page( 'bmw-dashboard', $label, $label, $cap, $slug, $cb );
} );

function bmw_page_dashboard() {
	global $wpdb; $p = $wpdb->prefix . 'bmw_';
	$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}participants" );
	echo '<div class="wrap"><h1>BMW Marathon dashboard</h1><p>Participants recorded: <strong>' . $n . '</strong></p><ul>';
	foreach ( $wpdb->get_results( "SELECT registration_status s, COUNT(*) c FROM {$p}participants GROUP BY registration_status" ) as $r ) echo '<li>' . esc_html( ucfirst( $r->s ) ) . ': ' . (int) $r->c . '</li>';
	echo '</ul><p><a class="button button-primary" href="' . esc_url( bmw_url( [ 'action' => 'add' ] ) ) . '">Add participant</a> Race categories and the registration form files are managed in Event Settings.</p></div>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'bmw-marathon_page_bmw-settings' === $hook ) wp_enqueue_media();
} );

function bmw_media_field( $key, $label ) {
	$id = (int) bmw_get( $key ); $url = $id ? wp_get_attachment_url( $id ) : '';
	echo '<tr><th>' . esc_html( $label ) . '</th><td><input type="number" name="' . esc_attr( $key ) . '" id="f_' . esc_attr( $key ) . '" value="' . $id . '" class="small-text"> ';
	echo '<button type="button" class="button bmw-pick" data-target="f_' . esc_attr( $key ) . '">Choose file</button> ';
	echo '<span>' . ( $url ? esc_html( basename( $url ) ) : 'None (uses default)' ) . '</span></td></tr>';
}

function bmw_page_settings() {
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.' );
	if ( isset( $_POST['bmw_save'] ) ) {
		check_admin_referer( 'bmw_save_settings' );
		bmw_save_settings( $_POST );
		bmw_audit( 'settings_saved', 'settings' );
		echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
		unset( $GLOBALS['bmw_cache'] );
	}
	$s = get_option( 'bmw_event', [] ); $s = wp_parse_args( $s, bmw_defaults() );
	$f = function ( $k, $label, $type = 'text', $hint = '' ) use ( $s ) {
		echo '<tr><th><label for="f_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) echo '<textarea class="large-text" rows="4" name="' . esc_attr( $k ) . '" id="f_' . esc_attr( $k ) . '">' . esc_textarea( $s[ $k ] ) . '</textarea>';
		elseif ( 'checkbox' === $type ) echo '<input type="checkbox" name="' . esc_attr( $k ) . '" value="1" ' . checked( $s[ $k ], 1, false ) . '>';
		else echo '<input class="regular-text" type="' . esc_attr( $type ) . '" name="' . esc_attr( $k ) . '" id="f_' . esc_attr( $k ) . '" value="' . esc_attr( $s[ $k ] ) . '">';
		if ( $hint ) echo '<p class="description">' . esc_html( $hint ) . '</p>';
		echo '</td></tr>';
	};
	echo '<div class="wrap"><h1>Event settings</h1><form method="post">'; wp_nonce_field( 'bmw_save_settings' );
	echo '<h2>Event</h2><table class="form-table">';
	$f( 'event_name', 'Event name' ); $f( 'organizer', 'Organizer' ); $f( 'tagline', 'Tagline' ); $f( 'event_year', 'Event year' );
	$f( 'event_date', 'Event date', 'date', 'Drives the countdown. Left blank until officially announced.' );
	$f( 'reporting_time', 'Reporting time', 'time' ); $f( 'start_time', 'Starting time', 'time' );
	$f( 'start_point', 'Starting point' ); $f( 'finish_point', 'Finishing point' );
	$f( 'description', 'Event description', 'textarea' ); $f( 'about_bn', 'About text (Bengali)', 'textarea' );
	echo '</table><h2>Registration</h2><table class="form-table">';
	$f( 'reg_open', 'Registration open', 'checkbox' );
	$f( 'race_categories', 'Race categories', 'textarea', 'One per line. Optional fee after a pipe, e.g. Name | 500' );
	$f( 'registration_fee', 'Default registration fee' ); $f( 'min_age', 'Minimum age', 'number' ); $f( 'tshirt_sizes', 'T-shirt sizes' );
	$f( 'reg_prefix', 'Registration ID prefix' ); $f( 'reg_start', 'Registration start number', 'number' ); $f( 'reg_pad', 'Registration digits', 'number' );
	$f( 'bib_prefix', 'BIB prefix' ); $f( 'bib_start', 'BIB start number', 'number', 'Changing start numbers affects only new tables. Issued numbers never change.' );
	echo '</table><h2>Branding</h2><table class="form-table">';
	bmw_media_field( 'logo_id', 'Logo (attachment ID)' ); bmw_media_field( 'favicon_id', 'Favicon' ); bmw_media_field( 'hero_id', 'Hero banner image' ); bmw_media_field( 'hero_video_id', 'Hero video (MP4 or WebM)' ); $f( 'hero_video_url', 'Or hero video URL', 'url', 'Direct link to an MP4 or WebM file. An uploaded video above takes priority. The hero image is used as the poster.' ); bmw_media_field( 'about_image_id', 'About section image' );
	bmw_media_field( 'form_docx_id', 'Registration form (DOCX)' ); bmw_media_field( 'form_pdf_id', 'Registration form (PDF)' );
	echo '</table><h2>Contact and footer</h2><table class="form-table">';
	$f( 'contact_email', 'Email', 'email' ); $f( 'contact_phone', 'Phone' ); $f( 'contact_address', 'Address' );
	$f( 'facebook', 'Facebook URL', 'url' ); $f( 'instagram', 'Instagram URL', 'url' ); $f( 'youtube', 'YouTube URL', 'url' ); $f( 'footer_text', 'Footer text', 'textarea' );
	echo '</table><p><button class="button button-primary" name="bmw_save" value="1">Save settings</button></p></form></div>';
	?>
	<script>
	document.querySelectorAll('.bmw-pick').forEach(function(b){b.addEventListener('click',function(){
		var t=document.getElementById(b.dataset.target);
		var m=wp.media({multiple:false});m.on('select',function(){t.value=m.state().get('selection').first().id;b.nextElementSibling.textContent='Selected ('+t.value+')';});m.open();});});
	</script>
	<?php
}

function bmw_page_documents() {
	if ( ! current_user_can( 'bmw_view_documents' ) ) wp_die( 'Not allowed.', 403 );
	global $wpdb; $p = $wpdb->prefix . 'bmw_';
	$rows = $wpdb->get_results( "SELECT d.*, pt.full_name, pt.registration_id FROM {$p}documents d LEFT JOIN {$p}participants pt ON pt.id = d.participant_id ORDER BY d.id DESC LIMIT 200" );
	echo '<div class="wrap"><h1>Uploaded documents</h1><p>Latest 200. Every view is recorded in the audit log.</p><table class="widefat striped"><thead><tr><th>Participant</th><th>Type</th><th>File</th><th>Uploaded</th></tr></thead><tbody>';
	foreach ( $rows as $r ) echo '<tr><td>' . esc_html( $r->registration_id . ' ' . $r->full_name ) . '</td><td>' . esc_html( bmw_doc_types()[ $r->document_type ] ?? $r->document_type ) . '</td><td><a target="_blank" href="' . esc_url( bmw_doc_link( $r->id ) ) . '">' . esc_html( $r->original_filename ) . '</a></td><td>' . esc_html( $r->created_at ) . '</td></tr>';
	if ( ! $rows ) echo '<tr><td colspan="4">No documents yet.</td></tr>';
	echo '</tbody></table></div>';
}
