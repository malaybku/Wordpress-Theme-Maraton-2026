<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_caps() {
	return [ 'bmw_manage_all','bmw_manage_settings','bmw_view_participants','bmw_add_participants','bmw_edit_participants',
		'bmw_delete_participants','bmw_approve_participants','bmw_upload_documents','bmw_view_documents',
		'bmw_generate_receipts','bmw_manage_gallery','bmw_manage_routes','bmw_view_reports','bmw_export_data' ];
}

function bmw_register_roles() {
	$all = array_fill_keys( bmw_caps(), true );
	add_role( 'bmw_super_admin', 'BMW Super Admin', $all + [ 'read' => true ] );
	add_role( 'bmw_event_manager', 'BMW Event Manager', [ 'read' => true,
		'bmw_manage_settings' => true, 'bmw_view_participants' => true, 'bmw_add_participants' => true, 'bmw_edit_participants' => true,
		'bmw_approve_participants' => true, 'bmw_view_documents' => true, 'bmw_manage_gallery' => true, 'bmw_manage_routes' => true,
		'bmw_view_reports' => true, 'bmw_export_data' => true, 'bmw_generate_receipts' => true, 'upload_files' => true ] );
	add_role( 'bmw_registration_operator', 'BMW Registration Operator', [ 'read' => true,
		'bmw_view_participants' => true, 'bmw_add_participants' => true, 'bmw_edit_participants' => true,
		'bmw_upload_documents' => true, 'bmw_generate_receipts' => true, 'upload_files' => true ] );
	add_role( 'bmw_participant', 'BMW Participant', [ 'read' => true, 'bmw_participant_portal' => true ] );
	if ( $admin = get_role( 'administrator' ) ) foreach ( bmw_caps() as $c ) $admin->add_cap( $c );
}

add_filter( 'show_admin_bar', function ( $show ) {
	$user = wp_get_current_user();
	if ( $user->ID && in_array( 'bmw_participant', (array) $user->roles, true ) && ! current_user_can( 'bmw_view_participants' ) ) {
		return false;
	}
	return $show;
} );
