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
	$status_counts = [ 'pending' => 0, 'approved' => 0, 'rejected' => 0 ];
	foreach ( $wpdb->get_results( "SELECT registration_status s, COUNT(*) c FROM {$p}participants GROUP BY registration_status" ) as $r ) {
		if ( array_key_exists( $r->s, $status_counts ) ) $status_counts[ $r->s ] = (int) $r->c;
	}
	$paid = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}participants WHERE payment_status = 'paid'" );
	$revenue = (float) $wpdb->get_var( "SELECT COALESCE(SUM(registration_fee), 0) FROM {$p}participants WHERE payment_status = 'paid'" );
	$recent = $wpdb->get_results( "SELECT id, registration_id, full_name, race_category, registration_status, payment_status FROM {$p}participants ORDER BY id DESC LIMIT 5" );
	$add = '<a class="btn btn-light" href="' . esc_url( bmw_url( [ 'action' => 'add' ] ) ) . '">+ Add participant</a>';
	echo '<div class="wrap">';
	bmw_admin_header( 'Dashboard', 'A clear view of registrations, payments and event operations.', $add );
	$stats = [
		[ 'Total participants', $n, 'dashicons-groups', 'All registrations' ],
		[ 'Approved', $status_counts['approved'], 'dashicons-yes-alt', $status_counts['pending'] . ' awaiting review' ],
		[ 'Paid', $paid, 'dashicons-money-alt', '₹' . number_format_i18n( $revenue, 2 ) . ' collected' ],
		[ 'Pending review', $status_counts['pending'], 'dashicons-clock', 'Registrations to action' ],
	];
	echo '<div class="row g-4 mb-4">';
	foreach ( $stats as $stat ) {
		echo '<div class="col-sm-6 col-xl-3"><div class="bmw-admin-stat"><div class="bmw-admin-stat-top"><span class="bmw-admin-stat-label">' . esc_html( $stat[0] ) . '</span><span class="bmw-admin-stat-icon"><span class="dashicons ' . esc_attr( $stat[2] ) . '"></span></span></div>';
		echo '<strong class="bmw-admin-stat-value">' . esc_html( $stat[1] ) . '</strong><p class="bmw-admin-stat-foot">' . esc_html( $stat[3] ) . '</p></div></div>';
	}
	echo '</div><div class="row g-4"><div class="col-12 col-xl-8">';
	bmw_admin_card_start( 'Recent participants', 'The latest registration activity' );
	if ( $recent ) {
		echo '<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Participant</th><th>Registration</th><th>Category</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>';
		foreach ( $recent as $r ) {
			$status_label = bmw_statuses()[ $r->registration_status ] ?? $r->registration_status;
			$payment_label = bmw_pay_statuses()[ $r->payment_status ] ?? $r->payment_status;
			echo '<tr><td><strong>' . esc_html( $r->full_name ) . '</strong></td><td>' . esc_html( $r->registration_id ) . '</td><td>' . esc_html( $r->race_category ) . '</td><td>' . bmw_admin_badge( $status_label, $r->registration_status ) . '</td><td>' . bmw_admin_badge( $payment_label, $r->payment_status ) . '</td><td><a class="btn btn-sm btn-outline-secondary" href="' . esc_url( bmw_url( [ 'action' => 'view', 'id' => $r->id ] ) ) . '">View</a></td></tr>';
		}
		echo '</tbody></table></div>';
	} else echo '<div class="bmw-admin-muted-box">No participants yet. Add the first registration to see it here.</div>';
	bmw_admin_card_end();
	echo '</div><div class="col-12 col-xl-4">';
	bmw_admin_card_start( 'Quick actions', 'Jump back into daily event work' );
	foreach ( [
		[ 'Participant management', bmw_url(), 'dashicons-admin-users' ],
		[ 'Event settings', admin_url( 'admin.php?page=bmw-settings' ), 'dashicons-admin-generic' ],
		[ 'Reports and exports', admin_url( 'admin.php?page=bmw-reports' ), 'dashicons-chart-bar' ],
		[ 'Marathon route', admin_url( 'admin.php?page=bmw-route' ), 'dashicons-location-alt' ],
	] as $link ) echo '<a class="bmw-admin-quick-link" href="' . esc_url( $link[1] ) . '"><span><span class="dashicons ' . esc_attr( $link[2] ) . ' me-2"></span>' . esc_html( $link[0] ) . '</span><span aria-hidden="true">→</span></a>';
	bmw_admin_card_end();
	echo '</div></div></div>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'bmw-marathon_page_bmw-settings' === $hook ) wp_enqueue_media();
} );

function bmw_media_field( $key, $label ) {
	$id = (int) bmw_get( $key ); $url = $id ? wp_get_attachment_url( $id ) : '';
	echo '<div class="col-12 col-md-6"><label class="form-label" for="f_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
	echo '<div class="d-flex flex-wrap align-items-center gap-2"><input type="number" name="' . esc_attr( $key ) . '" id="f_' . esc_attr( $key ) . '" value="' . $id . '" class="form-control" style="max-width:180px"> ';
	echo '<button type="button" class="btn btn-outline-secondary bmw-pick" data-target="f_' . esc_attr( $key ) . '">Choose file</button> ';
	echo '<span class="form-text">' . ( $url ? esc_html( basename( $url ) ) : 'None (uses default)' ) . '</span></div></div>';
}

function bmw_page_settings() {
	if ( ! current_user_can( 'bmw_manage_settings' ) ) wp_die( 'Not allowed.' );
	if ( isset( $_POST['bmw_save'] ) ) {
		check_admin_referer( 'bmw_save_settings' );
		bmw_save_settings( $_POST );
		bmw_audit( 'settings_saved', 'settings' );
		$saved_notice = '<div class="alert alert-success alert-dismissible fade show" role="alert">Settings saved.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
		unset( $GLOBALS['bmw_cache'] );
	}
	$s = get_option( 'bmw_event', [] ); $s = wp_parse_args( $s, bmw_defaults() );
	$f = function ( $k, $label, $type = 'text', $hint = '' ) use ( $s ) {
		bmw_admin_field( $k, $label, $s[ $k ], $type, [], false, $hint );
	};
	echo '<div class="wrap">';
	if ( ! empty( $saved_notice ) ) echo $saved_notice;
	bmw_admin_header( 'Event settings', 'Manage event details, registration rules, branding and contact information.' );
	echo '<form method="post">'; wp_nonce_field( 'bmw_save_settings' );
	bmw_admin_card_start( 'Event details', 'The public event identity and schedule' );
	echo '<div class="row g-3">';
	$f( 'event_name', 'Event name' ); $f( 'organizer', 'Organizer' ); $f( 'tagline', 'Tagline' ); $f( 'event_year', 'Event year' );
	$f( 'event_date', 'Event date', 'date', 'Drives the countdown. Left blank until officially announced.' );
	$f( 'reporting_time', 'Reporting time', 'time' ); $f( 'start_time', 'Starting time', 'time' );
	$f( 'start_point', 'Starting point' ); $f( 'finish_point', 'Finishing point' );
	$f( 'description', 'Event description', 'textarea' ); $f( 'about_bn', 'About text (Bengali)', 'textarea' );
	echo '</div>'; bmw_admin_card_end();
	bmw_admin_card_start( 'Registration', 'Categories, fees and identifier rules' );
	echo '<div class="row g-3">';
	$f( 'reg_open', 'Registration open', 'checkbox' );
	$f( 'race_categories', 'Race categories', 'textarea', 'One per line. Optional fee after a pipe, e.g. Name | 500' );
	$f( 'registration_fee', 'Default registration fee' );
	echo '<div class="col-12 col-md-6"><label class="form-label" for="f_default_payment_status">Default payment status</label><select class="form-select" id="f_default_payment_status" name="default_payment_status">';
	foreach ( bmw_pay_statuses() as $value => $label ) echo '<option value="' . esc_attr( $value ) . '"' . selected( $s['default_payment_status'], $value, false ) . '>' . esc_html( $label ) . '</option>';
	echo '</select><div class="form-text">Used for new participant registrations.</div></div>';
	$f( 'min_age', 'Minimum age', 'number' ); $f( 'tshirt_sizes', 'T-shirt sizes' );
	$f( 'reg_prefix', 'Registration ID prefix' ); $f( 'reg_start', 'Registration start number', 'number' ); $f( 'reg_pad', 'Registration digits', 'number' );
	$f( 'bib_prefix', 'BIB prefix' ); $f( 'bib_start', 'BIB start number', 'number', 'Changing start numbers affects only new tables. Issued numbers never change.' );
	echo '</div>'; bmw_admin_card_end();
	bmw_admin_card_start( 'Branding and documents', 'Upload assets from the WordPress media library' );
	echo '<div class="row g-3">';
	bmw_media_field( 'logo_id', 'Logo (attachment ID)' ); bmw_media_field( 'favicon_id', 'Favicon' ); bmw_media_field( 'hero_id', 'Hero banner image' ); bmw_media_field( 'hero_video_id', 'Hero video (MP4 or WebM)' );
	$f( 'hero_video_url', 'Or hero video URL', 'url', 'Direct link to an MP4 or WebM file. An uploaded video above takes priority. The hero image is used as the poster.' );
	bmw_media_field( 'about_image_id', 'About section image' ); bmw_media_field( 'form_docx_id', 'Registration form (DOCX)' ); bmw_media_field( 'form_pdf_id', 'Registration form (PDF)' );
	echo '</div>'; bmw_admin_card_end();
	bmw_admin_card_start( 'Contact and footer', 'Details shown on the public website' );
	echo '<div class="row g-3">';
	$f( 'contact_email', 'Email', 'email' ); $f( 'contact_phone', 'Phone' ); $f( 'contact_address', 'Address' );
	$f( 'facebook', 'Facebook URL', 'url' ); $f( 'instagram', 'Instagram URL', 'url' ); $f( 'youtube', 'YouTube URL', 'url' ); $f( 'footer_text', 'Footer text', 'textarea' );
	echo '</div>'; bmw_admin_card_end();
	echo '<div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" name="bmw_save" value="1">Save settings</button></div></form></div>';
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
	echo '<div class="wrap">';
	bmw_admin_header( 'Uploaded documents', 'The latest 200 files. Every view is recorded in the audit log.' );
	bmw_admin_card_start( 'Document library', 'Private, authenticated downloads' );
	echo '<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Participant</th><th>Type</th><th>File</th><th>Uploaded</th></tr></thead><tbody>';
	foreach ( $rows as $r ) echo '<tr><td>' . esc_html( $r->registration_id . ' ' . $r->full_name ) . '</td><td>' . esc_html( bmw_doc_types()[ $r->document_type ] ?? $r->document_type ) . '</td><td><a href="' . esc_url( bmw_doc_link( $r->id ) ) . '" target="_blank">' . esc_html( $r->original_filename ) . '</a></td><td>' . esc_html( $r->created_at ) . '</td></tr>';
	if ( ! $rows ) echo '<tr><td colspan="4" class="text-center text-muted py-4">No documents yet.</td></tr>';
	echo '</tbody></table></div>';
	bmw_admin_card_end();
	echo '</div>';
}
