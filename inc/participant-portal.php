<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_portal_field_keys() {
	return [ 'full_name', 'date_of_birth', 'gender', 'blood_group', 'mobile_number', 'email', 'emergency_phone', 'medical_conditions', 'race_category', 't_shirt_size', 'declaration_accepted' ];
}

function bmw_portal_guardian_keys() {
	return [ 'guardian_name', 'guardian_relationship', 'guardian_mobile', 'guardian_id_number', 'guardian_presence' ];
}

function bmw_portal_fields( $guardian = false ) {
	$keys = $guardian ? bmw_portal_guardian_keys() : bmw_portal_field_keys();
	return array_intersect_key( bmw_fields(), array_flip( $keys ) );
}

function bmw_current_participant() {
	global $wpdb;
	$uid = get_current_user_id();
	if ( ! $uid ) return null;
	$t = $wpdb->prefix . 'bmw_participants';
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d ORDER BY id DESC LIMIT 1", $uid ), ARRAY_A );
	if ( $row ) return $row;
	$mobile = bmw_normalize_mobile( get_user_meta( $uid, 'bmw_mobile_number', true ) );
	if ( $mobile ) {
		$rows = $wpdb->get_results( "SELECT * FROM $t WHERE mobile_number IS NOT NULL ORDER BY id DESC", ARRAY_A );
		foreach ( $rows as $candidate ) {
			if ( bmw_normalize_mobile( $candidate['mobile_number'] ) !== $mobile ) continue;
			if ( ! empty( $candidate['user_id'] ) && (int) $candidate['user_id'] !== $uid ) return false;
			if ( empty( $candidate['user_id'] ) ) $wpdb->update( $t, [ 'user_id' => $uid ], [ 'id' => $candidate['id'] ] );
			$candidate['user_id'] = $uid;
			return $candidate;
		}
		return null;
	}
	$email = wp_get_current_user()->user_email;
	if ( ! is_email( $email ) ) return null;
	$match = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE email = %s ORDER BY id DESC LIMIT 1", $email ), ARRAY_A );
	if ( ! $match ) return null;
	if ( ! empty( $match['user_id'] ) ) {
		if ( (int) $match['user_id'] === $uid ) return $match;
		return false;
	}
	$wpdb->update( $t, [ 'user_id' => $uid ], [ 'id' => $match['id'] ] );
	$match['user_id'] = $uid;
	return $match;
}

function bmw_portal_has_scanned_form( $pid ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d AND document_type = 'scanned_form' LIMIT 1", $pid ) );
}

function bmw_portal_send_confirmation( $pid, $created ) {
	$p = bmw_participant( $pid );
	if ( ! $p || ! is_email( $p['email'] ) ) return false;
	$o = bmw_email_opts();
	if ( $created && ! empty( $o['notify_participant'] ) ) return true;
	$status = bmw_statuses()[ $p['registration_status'] ] ?? $p['registration_status'];
	$subject = bmw_get( 'event_name' ) . ( $created ? ' registration confirmed' : ' registration updated' );
	$body = "Dear {$p['full_name']},\n\nYour registration for " . bmw_get( 'event_name' ) . ' has been ' . ( $created ? 'submitted and approved' : 'updated' ) . ".\n\nRegistration ID: {$p['registration_id']}\nBIB number: {$p['bib_number']}\nStatus: {$status}\n\nYou can sign in to edit your registration at " . bmw_login_page_url() . "\n\n" . bmw_get( 'organizer' );
	return bmw_send( $p['email'], $subject, $body );
}

function bmw_portal_collect() {
	$collected = bmw_collect( $_POST );
	$data = [];
	foreach ( array_merge( bmw_portal_field_keys(), bmw_portal_guardian_keys() ) as $key ) $data[ $key ] = $collected[ $key ];
	return $data;
}

add_action( 'admin_post_bmw_participant_portal_save', function () {
	global $wpdb;
	if ( ! current_user_can( 'bmw_participant_portal' ) ) wp_die( 'Not allowed.', 403 );
	check_admin_referer( 'bmw_participant_portal_save' );
	$current = bmw_current_participant();
	if ( false === $current ) wp_die( 'This registration is linked to another account.', 403 );
	$id = $current ? (int) $current['id'] : 0;
	if ( ! empty( $_POST['id'] ) && (int) $_POST['id'] !== $id ) wp_die( 'Invalid registration.', 403 );
	$data = bmw_portal_collect();
	$validation = array_merge( [ 'bib_number' => null, 'registration_fee' => null, 'admin_remarks' => null ], $current ?: [], $data );
	$errors = bmw_validate( $validation, $id );
	if ( ! empty( $data['email'] ) && ! is_email( $data['email'] ) ) $errors[] = 'Email is not valid.';
	if ( null !== $validation['age'] && $validation['age'] < 18 ) {
		foreach ( [ 'guardian_name', 'guardian_relationship', 'guardian_mobile', 'guardian_id_number' ] as $key ) {
			if ( empty( $data[ $key ] ) ) $errors[] = bmw_fields()[ $key ][0] . ' is required for participants under 18.';
		}
	}
	$has_scanned = $id ? bmw_portal_has_scanned_form( $id ) : false;
	if ( ! $has_scanned && empty( $_FILES['doc_scanned_form']['name'] ) ) $errors[] = 'Scanned registration form is required.';
	$errors = array_unique( $errors );
	if ( $errors ) {
		set_transient( 'bmw_form_' . get_current_user_id(), [ 'errors' => $errors, 'data' => $validation ], 120 );
		wp_safe_redirect( bmw_participants_page_url() ); exit;
	}
	$data['date_of_birth'] = $validation['date_of_birth'];
	$data['age'] = $validation['age'];
	$data['updated_at'] = current_time( 'mysql' );
	$created = ! $id;
	$t = $wpdb->prefix . 'bmw_participants';
	$wpdb->query( 'START TRANSACTION' );
	if ( $created ) {
		$data['registration_id'] = bmw_next_registration_id();
		$data['bib_number'] = bmw_next_bib();
		$data['registration_status'] = 'approved';
		$data['payment_status'] = bmw_get( 'default_payment_status', 'unpaid' ) ?: 'unpaid';
		$data['registration_fee'] = bmw_default_fee( $data['race_category'] );
		$data['created_by'] = get_current_user_id();
		$data['user_id'] = get_current_user_id();
		$data['created_at'] = $data['updated_at'];
		$ok = (bool) $wpdb->insert( $t, $data );
		$id = (int) $wpdb->insert_id;
	} else {
		$data['registration_status'] = $current['registration_status'];
		$data['user_id'] = get_current_user_id();
		$ok = false !== $wpdb->update( $t, $data, [ 'id' => $id, 'user_id' => get_current_user_id() ] );
	}
	if ( ! $ok || ! $id ) { $wpdb->query( 'ROLLBACK' ); wp_die( 'Could not save the registration. Nothing was changed.' ); }
	$wpdb->query( 'COMMIT' );
	$upload_errors = bmw_handle_uploads( $id, true );
	$has_scanned = bmw_portal_has_scanned_form( $id );
	if ( ! $has_scanned ) {
		if ( $created ) {
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d", $id ) ) as $doc ) {
				$path = bmw_doc_path( $doc );
				if ( $path ) wp_delete_file( $path );
			}
			$wpdb->delete( $wpdb->prefix . 'bmw_documents', [ 'participant_id' => $id ] );
			$wpdb->delete( $t, [ 'id' => $id ] );
			set_transient( 'bmw_form_' . get_current_user_id(), [ 'errors' => [ 'Scanned registration form is required. Please upload it and submit again.' ], 'data' => $validation ], 120 );
		} else {
			set_transient( 'bmw_notice_' . get_current_user_id(), [ 'error', 'Scanned registration form is required. Your other changes were saved.' ], 120 );
		}
		wp_safe_redirect( bmw_participants_page_url() ); exit;
	}
	bmw_audit( $created ? 'participant_created' : 'participant_updated', 'participant', $id );
	if ( $created ) do_action( 'bmw_participant_created', $id );
	$mail_sent = empty( $data['email'] ) || bmw_portal_send_confirmation( $id, $created );
	if ( $upload_errors ) $notice = [ 'warn', 'Saved, but some files were not uploaded: ' . implode( ' ', $upload_errors ) ];
	elseif ( ! $mail_sent ) $notice = [ 'warn', 'Registration saved, but the confirmation email could not be sent.' ];
	else $notice = [ 'success', $created ? 'Registration submitted and approved.' : 'Registration updated.' ];
	set_transient( 'bmw_notice_' . get_current_user_id(), $notice, 120 );
	wp_safe_redirect( bmw_participants_page_url() ); exit;
} );

function bmw_dashboard_notices() {
	$n = get_transient( 'bmw_notice_' . get_current_user_id() );
	if ( ! $n ) return;
	delete_transient( 'bmw_notice_' . get_current_user_id() );
	$class = 'success' === $n[0] ? ' dashboard-notice-success' : ( 'error' === $n[0] ? ' dashboard-notice-error' : '' );
	echo '<div class="dashboard-notice' . $class . '" role="status"><p>' . esc_html( $n[1] ) . '</p></div>';
}

function bmw_dashboard_field( $key, $label, $value, $type, $options = [], $required = false ) {
	$id = $key;
	$req = $required ? ' required' : '';
	$label_html = esc_html( $label ) . ( $required ? ' <span class="text-danger">*</span>' : '' );
	$full = in_array( $type, [ 'textarea', 'checkbox' ], true ) ? ' dashboard-field-full' : '';
	echo '<div class="dashboard-field' . $full . '">';
	if ( 'checkbox' === $type ) {
		echo '<label class="dashboard-checkbox" for="' . esc_attr( $id ) . '"><input type="checkbox" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '" value="1"' . checked( $value, 1, false ) . $req . '> <span>' . $label_html . '</span></label>';
	} else {
		echo '<label class="dashboard-field-label" for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
		if ( 'select' === $type ) {
			echo '<select class="dashboard-input" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '"' . $req . '><option value="">Select</option>';
			foreach ( $options as $option_value => $option_label ) {
				if ( is_int( $option_value ) ) $option_value = $option_label;
				echo '<option value="' . esc_attr( $option_value ) . '"' . selected( (string) $value, (string) $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea class="dashboard-input" rows="4" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '"' . $req . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input class="dashboard-input" type="' . esc_attr( $type ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '"' . $req . '>';
			if ( 'date_of_birth' === $key ) echo ' <strong id="bmw-age"></strong>';
		}
	}
	echo '</div>';
}

function bmw_participant_dashboard_titlebar() {
	if ( ! current_user_can( 'bmw_participant_portal' ) ) return;
	echo '<div class="dashboard-titlebar"><div class="wrap participant-dashboard dashboard-titlebar-inner"><div><span class="participant-auth-eyebrow">BMW Marathon · Participant access</span><h1>Participants Dashboard</h1><p>Review your registration, update your details, and manage your documents.</p></div><a class="btn btn-ghost" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Log out</a></div></div>';
}

function bmw_participant_dashboard() {
	global $wpdb;
	if ( ! current_user_can( 'bmw_participant_portal' ) ) {
		echo '<div class="dashboard-card"><h1>Participants</h1><p class="note">Your account does not have participant access. Please log in with a registered mobile number.</p><a class="btn btn-red" href="' . esc_url( bmw_login_page_url() ) . '">Go to login</a></div>';
		return;
	}
	$current = bmw_current_participant();
	bmw_dashboard_notices();
	if ( false === $current ) {
		echo '<div class="dashboard-card"><div class="dashboard-notice dashboard-notice-error"><p>This registration is linked to another account. Contact the event organizer.</p></div></div>';
		return;
	}
	$tr = get_transient( 'bmw_form_' . get_current_user_id() );
	if ( $tr ) {
		delete_transient( 'bmw_form_' . get_current_user_id() );
		$keys = array_flip( array_merge( bmw_portal_field_keys(), bmw_portal_guardian_keys() ) );
		$current = array_merge( $current ?: [], array_intersect_key( $tr['data'], $keys ) );
		foreach ( $tr['errors'] as $error ) echo '<div class="dashboard-notice dashboard-notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
	$id = $current ? (int) $current['id'] : 0;
	if ( $id ) {
		$status = $current['registration_status'];
		echo '<div class="dashboard-status"><strong>Registration ID: ' . esc_html( $current['registration_id'] ) . '</strong><span class="dashboard-badge dashboard-badge-' . esc_attr( sanitize_html_class( $status ) ) . '">' . esc_html( bmw_statuses()[ $status ] ?? $status ) . '</span></div>';
	}
	if ( $id && 'approved' === $current['registration_status'] ) echo '<div class="dashboard-actions dashboard-receipt-action"><a class="btn btn-red" target="_blank" href="' . esc_url( bmw_receipt_url( $id ) ) . '">Receipt / Print application</a></div>';
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bmw_participant_portal_save"><input type="hidden" name="id" value="' . $id . '">';
	wp_nonce_field( 'bmw_participant_portal_save' );
	echo '<section class="dashboard-card"><h2>Participant details</h2><p>Fields marked * are required.</p><div class="dashboard-grid">';
	foreach ( bmw_portal_fields() as $key => $field ) bmw_dashboard_field( $key, $field[0], $current[ $key ] ?? '', $field[1], $field[4] ?? [], ! empty( $field[3] ) );
	echo '</div></section>';
	echo '<section class="dashboard-card"><h2>Guardian</h2><p>All guardian fields are required for participants under 18.</p><div class="dashboard-grid" id="bmw-portal-guardian">';
	foreach ( bmw_portal_fields( true ) as $key => $field ) bmw_dashboard_field( $key, $field[0], $current[ $key ] ?? '', $field[1], $field[4] ?? [], false );
	echo '</div></section>';
	$docs = $id ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d AND document_type IN ('scanned_form','photo') ORDER BY id", $id ) ) : [];
	$doc_map = [];
	foreach ( $docs as $doc ) $doc_map[ $doc->document_type ] = $doc;
	echo '<section class="dashboard-card"><h2>Documents</h2><p>PDF, JPG, JPEG or PNG, up to ' . esc_html( size_format( bmw_max_upload() ) ) . ' each. Scanned registration form is required when no form is already uploaded.</p><div class="dashboard-docs">';
	foreach ( [ 'scanned_form', 'photo' ] as $type ) {
		$label = bmw_doc_types()[ $type ];
		$required = 'scanned_form' === $type && empty( $doc_map[ $type ] );
		$accept = 'photo' === $type ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png';
		echo '<div class="dashboard-field"><label class="dashboard-field-label" for="doc_' . esc_attr( $type ) . '">' . esc_html( $label ) . ( $required ? ' *' : '' ) . '</label>';
		echo '<input class="dashboard-input" type="file" id="doc_' . esc_attr( $type ) . '" name="doc_' . esc_attr( $type ) . '" accept="' . esc_attr( $accept ) . '"' . ( $required ? ' required' : '' ) . '>';
		if ( ! empty( $doc_map[ $type ] ) ) echo '<div class="dashboard-doc-current">Current: <a href="' . esc_url( bmw_doc_link( $doc_map[ $type ]->id ) ) . '" target="_blank">' . esc_html( $doc_map[ $type ]->original_filename ) . '</a></div>';
		echo '</div>';
	}
	echo '</div></section>';
	echo '<div class="dashboard-actions"><button class="btn btn-red">' . ( $id ? 'Save changes' : 'Submit your form' ) . '</button></div></form>';
	?>
	<script>
	(function(){
	  var dob=document.getElementById('date_of_birth'),out=document.getElementById('bmw-age'),eventDate=<?php echo wp_json_encode( bmw_get( 'event_date' ) ?: '' ); ?>;
	  var fields=['guardian_name','guardian_relationship','guardian_mobile','guardian_id_number','guardian_presence'];
	  function toggleGuardian(){
	    var minor=false;
	    if(dob.value){
	      var birth=new Date(dob.value+'T00:00:00'),on=eventDate?new Date(eventDate+'T00:00:00'):new Date(),age=on.getFullYear()-birth.getFullYear(),month=on.getMonth()-birth.getMonth();
	      if(month<0||(month===0&&on.getDate()<birth.getDate()))age--;
	      minor=age<18;
	      if(out)out.textContent='Age '+age+(eventDate?' on event day':'')+(minor?' (minor: guardian details required)':'');
	    }else if(out){out.textContent='';}
	    fields.forEach(function(id){var field=document.getElementById(id);if(field)field.required=minor;});
	  }
	  if(dob){dob.addEventListener('input',toggleGuardian);dob.addEventListener('change',toggleGuardian);toggleGuardian();}
	})();
	</script>
	<?php
}
