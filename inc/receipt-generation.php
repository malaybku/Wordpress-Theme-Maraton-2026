<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_get_receipt( $pid, $regen = false ) {
	global $wpdb; $t = $wpdb->prefix . 'bmw_receipts';
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE participant_id = %d ORDER BY id DESC LIMIT 1", $pid ) );
	if ( $r && $regen ) { // number and QR token stay the same so printed copies remain valid
		$wpdb->update( $t, [ 'generated_at' => current_time( 'mysql' ) ], [ 'id' => $r->id ] );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $r->id ) );
	}
	if ( $r ) return $r;
	$wpdb->insert( $t, [ 'participant_id' => $pid,
		'receipt_number' => 'RCPT-' . gmdate( 'y' ) . '-' . str_pad( (string) bmw_next_counter( 'receipt' ), 5, '0', STR_PAD_LEFT ),
		'verify_token' => strtolower( wp_generate_password( 24, false ) ), 'generated_at' => current_time( 'mysql' ) ] );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $wpdb->insert_id ) );
}

function bmw_receipt_url( $pid, $op = 'view' ) {
	return wp_nonce_url( add_query_arg( [ 'action' => 'bmw_receipt', 'id' => $pid, 'op' => $op ], admin_url( 'admin-post.php' ) ), 'bmw_rc_' . $pid );
}

function bmw_verify_url( $token ) { return add_query_arg( 'code', rawurlencode( $token ), home_url( '/' ) ) . '#verify'; }

add_action( 'admin_post_bmw_receipt', function () {
	global $wpdb;
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'bmw_rc_' . $id );
	$p = bmw_participant( $id );
	if ( ! $p ) wp_die( 'Participant not found.', 404 );
	$current = current_user_can( 'bmw_participant_portal' ) ? bmw_current_participant() : null;
	$is_owner = $current && (int) $current['id'] === $id;
	$can_manage = current_user_can( 'bmw_generate_receipts' );
	if ( ! $can_manage && ! $is_owner ) wp_die( 'Not allowed.', 403 );
	if ( $is_owner && 'approved' !== $p['registration_status'] ) wp_die( 'Your receipt will be available after approval.', 403 );
	$regen = $can_manage && 'regen' === ( $_GET['op'] ?? '' );
	$receipt = bmw_get_receipt( $id, $regen );
	$pay = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_payments WHERE participant_id = %d ORDER BY id DESC LIMIT 1", $id ) );
	$photo = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE participant_id = %d AND document_type = 'photo' ORDER BY id DESC LIMIT 1", $id ) );
	$photo_url = $photo && ( $can_manage && current_user_can( 'bmw_view_documents' ) || $is_owner ) ? bmw_doc_link( $photo->id ) : '';
	$back_url = $is_owner ? bmw_participants_page_url() : admin_url( 'admin.php?page=' . BMW_PAGE . '&action=view&id=' . $id );
	bmw_audit( $regen ? 'receipt_regenerated' : 'receipt_viewed', 'participant', $id, $receipt->receipt_number );
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	include BMW_DIR . '/templates/receipt-template.php';
	exit;
} );

/* ---------- Payments ---------- */
function bmw_pay_methods() { return [ 'Cash', 'UPI', 'Bank transfer', 'Cheque', 'Other' ]; }

add_action( 'admin_post_bmw_record_payment', function () {
	global $wpdb;
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'bmw_pay_' . $id );
	if ( ! current_user_can( 'bmw_edit_participants' ) ) wp_die( 'Not allowed.', 403 );
	if ( ! bmw_participant( $id ) ) wp_die( 'Participant not found.', 404 );
	$status = sanitize_key( $_POST['status'] ?? '' );
	$method = sanitize_text_field( wp_unslash( $_POST['method'] ?? '' ) );
	$amount = ( isset( $_POST['amount'] ) && is_numeric( $_POST['amount'] ) && $_POST['amount'] >= 0 ) ? round( (float) $_POST['amount'], 2 ) : null;
	if ( ! isset( bmw_pay_statuses()[ $status ] ) || ( $method && ! in_array( $method, bmw_pay_methods(), true ) ) ) wp_die( 'Invalid payment details.' );
	$now = current_time( 'mysql' );
	$wpdb->insert( $wpdb->prefix . 'bmw_payments', [ 'participant_id' => $id, 'amount' => $amount, 'method' => $method ?: null,
		'transaction_id' => sanitize_text_field( wp_unslash( $_POST['transaction_id'] ?? '' ) ) ?: null, 'status' => $status,
		'paid_at' => 'paid' === $status ? $now : null, 'recorded_by' => get_current_user_id() ] );
	$upd = [ 'payment_status' => $status, 'updated_at' => $now ];
	if ( null !== $amount && 'paid' === $status ) $upd['registration_fee'] = $amount;
	$wpdb->update( $wpdb->prefix . 'bmw_participants', $upd, [ 'id' => $id ] );
	bmw_audit( 'payment_recorded', 'participant', $id, $status );
	set_transient( 'bmw_notice_' . get_current_user_id(), [ 'success', 'Payment recorded.' ], 120 );
	wp_safe_redirect( bmw_url( [ 'action' => 'view', 'id' => $id ] ) ); exit;
} );

/* ---------- Public verification (limited data, rate limited) ----------
 * Accepts the long code from the receipt QR, or a Registration ID together with the last 4 digits of the registered mobile.
 * A Registration ID alone is never enough: IDs are sequential, so that would let anyone list participants' names.
 * Returns null (no match), false (rate limited), 'need_mobile', or a row of limited fields. */
function bmw_verify_lookup( $input, $mob = '' ) {
	global $wpdb;
	$input = trim( (string) $input );
	if ( '' === $input ) return null;
	$is_token = (bool) preg_match( '/^[A-Za-z0-9]{24}$/', $input );
	$mob = preg_replace( '/\D/', '', (string) $mob );
	if ( ! $is_token && 4 !== strlen( $mob ) ) return 'need_mobile';
	$key = 'bmw_vr_' . ( $is_token ? 't_' : 'i_' ) . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); $n = (int) get_transient( $key );
	if ( $n >= ( $is_token ? 30 : 10 ) ) return false;
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
	$p = $wpdb->prefix . 'bmw_';
	if ( $is_token ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT pt.registration_id, pt.bib_number, pt.full_name, pt.race_category, pt.registration_status, r.receipt_number
			FROM {$p}receipts r JOIN {$p}participants pt ON pt.id = r.participant_id WHERE r.verify_token = %s", strtolower( $input ) ) );
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT pt.registration_id, pt.bib_number, pt.full_name, pt.race_category, pt.registration_status, pt.mobile_number,
		(SELECT receipt_number FROM {$p}receipts r WHERE r.participant_id = pt.id ORDER BY r.id DESC LIMIT 1) AS receipt_number
		FROM {$p}participants pt WHERE pt.registration_id = %s", strtoupper( $input ) ) );
	if ( ! $row ) return null;
	$last4 = substr( preg_replace( '/\D/', '', (string) $row->mobile_number ), -4 );
	if ( 4 !== strlen( $last4 ) || ! hash_equals( $last4, $mob ) ) return null;
	unset( $row->mobile_number );
	return $row;
}

add_action( 'wp_head', function () {
	if ( is_front_page() && isset( $_GET['code'] ) ) echo '<meta name="robots" content="noindex,nofollow">' . "\n";
}, 1 );

/* ---------- Receipts list and payments list ---------- */
function bmw_page_receipts() {
	if ( ! current_user_can( 'bmw_generate_receipts' ) ) wp_die( 'Not allowed.', 403 );
	global $wpdb; $p = $wpdb->prefix . 'bmw_';
	$rows = $wpdb->get_results( "SELECT r.*, pt.full_name, pt.registration_id FROM {$p}receipts r JOIN {$p}participants pt ON pt.id = r.participant_id ORDER BY r.id DESC LIMIT 200" );
	echo '<div class="wrap">';
	bmw_admin_header( 'Receipts', 'Open, print or regenerate participant receipts.' );
	bmw_admin_card_start( 'Receipt registry' );
	echo '<table class="widefat striped table table-hover align-middle"><thead><tr><th>Receipt</th><th>Registration ID</th><th>Name</th><th>Generated</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) echo '<tr><td>' . esc_html( $r->receipt_number ) . '</td><td>' . esc_html( $r->registration_id ) . '</td><td>' . esc_html( $r->full_name ) . '</td><td>' . esc_html( $r->generated_at ) . '</td><td><a target="_blank" href="' . esc_url( bmw_receipt_url( $r->participant_id ) ) . '">Open / print</a> | <a target="_blank" href="' . esc_url( bmw_receipt_url( $r->participant_id, 'regen' ) ) . '">Regenerate</a></td></tr>';
	if ( ! $rows ) echo '<tr><td colspan="5">No receipts yet. Open a participant and click Generate receipt.</td></tr>';
	echo '</tbody></table>';
	bmw_admin_card_end();
	echo '</div>';
}

function bmw_page_payments() {
	if ( ! current_user_can( 'bmw_view_participants' ) ) wp_die( 'Not allowed.', 403 );
	global $wpdb; $p = $wpdb->prefix . 'bmw_';
	$rows = $wpdb->get_results( "SELECT y.*, pt.full_name, pt.registration_id FROM {$p}payments y JOIN {$p}participants pt ON pt.id = y.participant_id ORDER BY y.id DESC LIMIT 200" );
	echo '<div class="wrap">';
	bmw_admin_header( 'Payments', 'Review payment records and transaction details.' );
	echo '<p class="text-muted">Record a payment from the participant page.</p>';
	bmw_admin_card_start( 'Payment history' );
	echo '<table class="widefat striped table table-hover align-middle"><thead><tr><th>Registration ID</th><th>Name</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Status</th><th>Date</th></tr></thead><tbody>';
	foreach ( $rows as $r ) echo '<tr><td>' . esc_html( $r->registration_id ) . '</td><td>' . esc_html( $r->full_name ) . '</td><td>' . esc_html( $r->amount ) . '</td><td>' . esc_html( $r->method ) . '</td><td>' . esc_html( $r->transaction_id ) . '</td><td>' . bmw_admin_badge( ucfirst( $r->status ), $r->status ) . '</td><td>' . esc_html( $r->paid_at ) . '</td></tr>';
	if ( ! $rows ) echo '<tr><td colspan="7">No payments recorded.</td></tr>';
	echo '</tbody></table>';
	bmw_admin_card_end();
	echo '</div>';
}
