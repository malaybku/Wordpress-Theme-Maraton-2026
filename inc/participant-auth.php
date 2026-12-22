<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_normalize_mobile( $value ) {
	return preg_replace( '/\D+/', '', (string) $value );
}

function bmw_valid_mobile( $value ) {
	return (bool) preg_match( '/^[0-9]{10,15}$/', bmw_normalize_mobile( $value ) );
}

function bmw_auth_redirect( $code ) {
	wp_safe_redirect( add_query_arg( 'bmw_auth', $code, bmw_login_page_url() ) ); exit;
}

function bmw_check_auth_nonce( $action ) {
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! $nonce || ! wp_verify_nonce( $nonce, $action ) ) bmw_auth_redirect( 'nonce_expired' );
}

function bmw_refresh_auth_nonce() {
	nocache_headers();
	wp_send_json_success( [
		'login' => wp_create_nonce( 'bmw_participant_login' ),
		'register' => wp_create_nonce( 'bmw_participant_register' ),
	] );
}
add_action( 'wp_ajax_bmw_refresh_auth_nonce', 'bmw_refresh_auth_nonce' );
add_action( 'wp_ajax_nopriv_bmw_refresh_auth_nonce', 'bmw_refresh_auth_nonce' );

function bmw_find_participant_by_mobile( $mobile ) {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}bmw_participants WHERE mobile_number IS NOT NULL ORDER BY id DESC", ARRAY_A );
	foreach ( $rows as $row ) if ( bmw_normalize_mobile( $row['mobile_number'] ) === $mobile ) return $row;
	return null;
}

function bmw_find_user_by_mobile( $mobile ) {
	$users = get_users( [ 'meta_key' => 'bmw_mobile_number', 'meta_value' => $mobile, 'number' => 1 ] );
	if ( $users ) return $users[0];
	$user = get_user_by( 'login', $mobile );
	if ( $user ) return $user;
	$participant = bmw_find_participant_by_mobile( $mobile );
	if ( $participant && ! empty( $participant['user_id'] ) ) return get_user_by( 'id', (int) $participant['user_id'] );
	return null;
}

function bmw_auth_message( $code ) {
	$messages = [
		'login_error' => 'Invalid mobile number or password.',
		'mobile_invalid' => 'Enter a valid mobile number (10–15 digits).',
		'password_short' => 'Password must be at least 8 characters.',
		'password_mismatch' => 'Passwords do not match.',
		'mobile_exists' => 'This mobile number is already registered or linked to another account.',
		'register_failed' => 'Could not create the account. Please try again.',
		'nonce_expired' => 'Your form session expired. Please try again.',
	];
	return $messages[ $code ] ?? '';
}

add_action( 'admin_post_bmw_participant_login', 'bmw_participant_login' );
add_action( 'admin_post_nopriv_bmw_participant_login', 'bmw_participant_login' );
function bmw_participant_login() {
	bmw_check_auth_nonce( 'bmw_participant_login' );
	$mobile = bmw_normalize_mobile( $_POST['mobile_number'] ?? '' );
	$password = (string) ( $_POST['password'] ?? '' );
	if ( ! bmw_valid_mobile( $mobile ) || '' === $password ) bmw_auth_redirect( 'login_error' );
	$user = bmw_find_user_by_mobile( $mobile );
	if ( ! $user || ! in_array( 'bmw_participant', (array) $user->roles, true ) ) bmw_auth_redirect( 'login_error' );
	$result = wp_signon( [ 'user_login' => $user->user_login, 'user_password' => $password, 'remember' => true ], false );
	if ( is_wp_error( $result ) ) bmw_auth_redirect( 'login_error' );
	wp_safe_redirect( bmw_participants_page_url() ); exit;
}

add_action( 'admin_post_bmw_participant_register', 'bmw_participant_register' );
add_action( 'admin_post_nopriv_bmw_participant_register', 'bmw_participant_register' );
function bmw_participant_register() {
	global $wpdb;
	bmw_check_auth_nonce( 'bmw_participant_register' );
	$mobile = bmw_normalize_mobile( $_POST['mobile_number'] ?? '' );
	$password = (string) ( $_POST['password'] ?? '' );
	$confirm = (string) ( $_POST['password_confirm'] ?? '' );
	if ( ! bmw_valid_mobile( $mobile ) ) bmw_auth_redirect( 'mobile_invalid' );
	if ( strlen( $password ) < 8 ) bmw_auth_redirect( 'password_short' );
	if ( ! hash_equals( $password, $confirm ) ) bmw_auth_redirect( 'password_mismatch' );
	if ( bmw_find_user_by_mobile( $mobile ) ) bmw_auth_redirect( 'mobile_exists' );
	$participant = bmw_find_participant_by_mobile( $mobile );
	if ( $participant && ! empty( $participant['user_id'] ) ) bmw_auth_redirect( 'mobile_exists' );
	$user_id = wp_insert_user( [
		'user_login' => $mobile,
		'user_pass' => $password,
		'user_email' => '',
		'user_nicename' => $mobile,
		'display_name' => 'Participant ' . $mobile,
		'role' => 'bmw_participant',
		'meta_input' => [ 'bmw_mobile_number' => $mobile ],
	] );
	if ( is_wp_error( $user_id ) ) bmw_auth_redirect( 'register_failed' );
	if ( $participant ) $wpdb->update( $wpdb->prefix . 'bmw_participants', [ 'user_id' => $user_id ], [ 'id' => $participant['id'] ] );
	$user = get_user_by( 'id', $user_id );
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );
	do_action( 'wp_login', $user->user_login, $user );
	wp_safe_redirect( bmw_participants_page_url() ); exit;
}
