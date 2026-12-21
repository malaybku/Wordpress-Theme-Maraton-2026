<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_is_admin_ui_screen() {
	if ( ! is_admin() ) return false;
	$screen = get_current_screen();
	if ( ! $screen ) return false;
	return 0 === strpos( $screen->id, 'bmw-marathon_page_' ) || in_array( $screen->id, [ 'toplevel_page_bmw-dashboard', 'toplevel_page_bmw-participants' ], true );
}

add_action( 'admin_enqueue_scripts', function () {
	if ( ! bmw_is_admin_ui_screen() ) return;
	wp_enqueue_style( 'bmw-bootstrap-5', BMW_URI . '/assets/vendor/bootstrap/bootstrap.min.css', [], '5.3.8' );
	wp_enqueue_style( 'bmw-admin-ui', BMW_URI . '/assets/css/admin.css', [ 'bmw-bootstrap-5' ], BMW_VERSION );
	wp_enqueue_script( 'bmw-bootstrap-5', BMW_URI . '/assets/vendor/bootstrap/bootstrap.bundle.min.js', [], '5.3.8', true );
	wp_enqueue_script( 'bmw-admin-ui', BMW_URI . '/assets/js/admin.js', [ 'bmw-bootstrap-5' ], BMW_VERSION, true );
}, 20 );

add_filter( 'admin_body_class', function ( $classes ) {
	if ( bmw_is_admin_ui_screen() ) $classes .= ' bmw-admin';
	return $classes;
} );

function bmw_admin_header( $title, $subtitle = '', $actions = '' ) {
	echo '<header class="bmw-admin-header">';
	echo '<div class="bmw-admin-header-copy">';
	$section = current_user_can( 'bmw_participant_portal' ) && ! current_user_can( 'bmw_view_participants' ) ? 'Participant Portal' : 'Administration';
	echo '<div class="bmw-admin-eyebrow">BMW Marathon <span>/</span> ' . esc_html( $section ) . '</div>';
	echo '<h1 class="bmw-admin-title">' . esc_html( $title ) . '</h1>';
	if ( $subtitle ) echo '<p class="bmw-admin-subtitle">' . esc_html( $subtitle ) . '</p>';
	echo '</div>';
	if ( $actions ) echo '<div class="bmw-admin-header-actions">' . wp_kses_post( $actions ) . '</div>';
	echo '</header>';
}

function bmw_admin_card_start( $title = '', $subtitle = '' ) {
	echo '<section class="card bmw-admin-card">';
	if ( $title ) {
		echo '<div class="card-header bg-white"><div class="bmw-admin-card-heading">';
		echo '<h2 class="h5 mb-0">' . esc_html( $title ) . '</h2>';
		if ( $subtitle ) echo '<p class="mb-0 mt-1">' . esc_html( $subtitle ) . '</p>';
		echo '</div></div>';
	}
	echo '<div class="card-body">';
}

function bmw_admin_card_end() {
	echo '</div></section>';
}

function bmw_admin_badge( $label, $status = '' ) {
	$status = sanitize_html_class( (string) $status );
	$types = [ 'approved' => 'success', 'paid' => 'success', 'active' => 'success', 'pending' => 'warning', 'unpaid' => 'danger', 'rejected' => 'danger', 'waived' => 'info' ];
	$type = $types[ $status ] ?? 'secondary';
	return '<span class="badge rounded-pill text-bg-' . esc_attr( $type ) . '">' . esc_html( $label ) . '</span>';
}

function bmw_admin_field( $name, $label, $value = '', $type = 'text', $options = [], $required = false, $hint = '' ) {
	$id = 'bmw-field-' . preg_replace( '/[^a-zA-Z0-9_-]/', '-', $name );
	$required_attr = $required ? ' required' : '';
	$label_html = esc_html( $label ) . ( $required ? ' <span class="text-danger">*</span>' : '' );
	$wrap_class = in_array( $type, [ 'textarea', 'checkbox' ], true ) ? 'col-12' : 'col-12 col-md-6';
	echo '<div class="' . esc_attr( $wrap_class ) . '">';
	if ( 'checkbox' === $type ) {
		echo '<div class="form-check form-switch">';
		echo '<input class="form-check-input" type="checkbox" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="1"' . checked( $value, 1, false ) . $required_attr . '>';
		echo '<label class="form-check-label" for="' . esc_attr( $id ) . '">' . $label_html . '</label></div>';
	} else {
		echo '<label class="form-label" for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
		if ( 'select' === $type ) {
			echo '<select class="form-select" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '"' . $required_attr . '><option value="">Select an option</option>';
			foreach ( $options as $option_value => $option_label ) {
				if ( is_int( $option_value ) ) $option_value = $option_label;
				echo '<option value="' . esc_attr( $option_value ) . '"' . selected( (string) $value, (string) $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea class="form-control" rows="4" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '"' . $required_attr . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input class="form-control" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '"' . $required_attr . '>';
		}
	}
	if ( $hint ) echo '<div class="form-text">' . esc_html( $hint ) . '</div>';
	echo '</div>';
}
