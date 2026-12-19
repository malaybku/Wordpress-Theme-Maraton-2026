<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_doc_types() {
	return [ 'scanned_form' => 'Scanned registration form', 'photo' => 'Participant photo', 'age_proof' => 'Age proof', 'guardian_id' => 'Guardian ID',
		'participant_signature' => 'Participant signature', 'guardian_signature' => 'Guardian signature', 'additional' => 'Additional documents' ];
}

function bmw_max_upload() { return (int) apply_filters( 'bmw_max_upload_bytes', 5 * MB_IN_BYTES ); }

/** Validates and stores one uploaded file in private storage. Returns true or an error string. */
function bmw_store_upload( $pid, $type, $name, $tmp, $err, $size ) {
	global $wpdb;
	if ( UPLOAD_ERR_NO_FILE === $err ) return true;
	if ( UPLOAD_ERR_OK !== $err || ! is_uploaded_file( $tmp ) ) return "$name: upload failed.";
	if ( $size > bmw_max_upload() ) return "$name: larger than " . size_format( bmw_max_upload() ) . '.';
	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$ok  = [ 'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png' ];
	if ( ! isset( $ok[ $ext ] ) ) return "$name: only PDF, JPG, JPEG or PNG allowed.";
	$mime = ( new finfo( FILEINFO_MIME_TYPE ) )->file( $tmp );
	if ( $mime !== $ok[ $ext ] ) return "$name: file content does not match its extension.";
	$dir = bmw_private_dir() . '/' . (int) $pid;
	wp_mkdir_p( $dir );
	$stored = strtolower( wp_generate_password( 24, false ) ) . '.' . $ext;
	if ( ! move_uploaded_file( $tmp, "$dir/$stored" ) ) return "$name: could not be saved.";
	$wpdb->insert( $wpdb->prefix . 'bmw_documents', [ 'participant_id' => $pid, 'document_type' => $type,
		'original_filename' => sanitize_file_name( $name ), 'storage_path' => (int) $pid . '/' . $stored, 'file_type' => $mime,
		'file_size' => (int) $size, 'uploaded_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ) ] );
	bmw_audit( 'document_uploaded', 'participant', $pid, $type );
	return true;
}

function bmw_handle_uploads( $pid ) {
	$errors = [];
	if ( ! current_user_can( 'bmw_upload_documents' ) ) return $errors;
	foreach ( bmw_doc_types() as $type => $label ) {
		$key = 'doc_' . $type;
		if ( empty( $_FILES[ $key ] ) ) continue;
		$f = $_FILES[ $key ];
		if ( is_array( $f['name'] ) ) {
			foreach ( $f['name'] as $i => $n ) {
				$r = bmw_store_upload( $pid, $type, $n, $f['tmp_name'][ $i ], $f['error'][ $i ], $f['size'][ $i ] );
				if ( true !== $r ) $errors[] = $r;
			}
		} else {
			$r = bmw_store_upload( $pid, $type, $f['name'], $f['tmp_name'], $f['error'], $f['size'] );
			if ( true !== $r ) $errors[] = $r;
		}
	}
	return $errors;
}

function bmw_doc_path( $row ) {
	$base = realpath( bmw_private_dir() );
	$path = realpath( $base . '/' . $row->storage_path );
	return ( $path && 0 === strpos( $path, $base . DIRECTORY_SEPARATOR ) && is_file( $path ) ) ? $path : false;
}

function bmw_doc_link( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=bmw_download_doc&id=' . (int) $id ), 'bmw_doc_' . (int) $id );
}

/** Authenticated, role-checked, audited download. */
add_action( 'admin_post_bmw_download_doc', function () {
	global $wpdb;
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'bmw_doc_' . $id );
	if ( ! current_user_can( 'bmw_view_documents' ) ) wp_die( 'You are not allowed to view documents.', 403 );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bmw_documents WHERE id = %d", $id ) );
	$path = $row ? bmw_doc_path( $row ) : false;
	if ( ! $path ) wp_die( 'File not found.', 404 );
	bmw_audit( 'document_viewed', 'participant', $row->participant_id, $row->document_type );
	nocache_headers();
	header( 'Content-Type: ' . $row->file_type );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: inline; filename="' . rawurlencode( $row->original_filename ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
} );
