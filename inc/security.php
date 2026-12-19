<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Private storage outside public access: wp-content/uploads/bmw-private (deny-all). Downloads go through an authenticated handler (stage 2). */
function bmw_private_dir() {
	$u   = wp_upload_dir();
	$dir = trailingslashit( $u['basedir'] ) . 'bmw-private';
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
		file_put_contents( $dir . '/index.html', '' );
	}
	return $dir;
}

function bmw_audit( $action, $object_type = '', $object_id = 0, $details = '' ) {
	global $wpdb;
	$wpdb->insert( $wpdb->prefix . 'bmw_audit_logs', [
		'user_id' => get_current_user_id(), 'action' => sanitize_key( $action ),
		'object_type' => sanitize_key( $object_type ), 'object_id' => absint( $object_id ),
		'details' => sanitize_text_field( $details ),
		'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
		'created_at' => current_time( 'mysql' ),
	] );
}

add_action( 'init', function () {
	remove_action( 'wp_head', 'wp_generator' );
} );
