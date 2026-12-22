<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'bmw-marathon', BMW_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus( [ 'primary' => __( 'Primary Menu', 'bmw-marathon' ) ] );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'bmw-main', BMW_URI . '/assets/css/main.css', [], BMW_VERSION );
	wp_enqueue_script( 'bmw-main', BMW_URI . '/assets/js/main.js', [], BMW_VERSION, true );
	wp_localize_script( 'bmw-main', 'BMW', [ 'eventDate' => bmw_get( 'event_date' ) . ( bmw_get( 'start_time' ) ? 'T' . bmw_get( 'start_time' ) : '' ), 'authNonceUrl' => admin_url( 'admin-ajax.php' ) ] );
} );

/** Logo URL: uploaded logo, else bundled placeholder. */
function bmw_logo_url() {
	$id = (int) bmw_get( 'logo_id' );
	if ( $id && ( $u = wp_get_attachment_image_url( $id, 'full' ) ) ) return $u;
	return BMW_URI . '/assets/images/logo-placeholder.svg';
}

function bmw_logo_img( $class = '' ) {
	printf( '<img class="%s" src="%s" alt="%s" width="56" height="56" decoding="async">',
		esc_attr( $class ), esc_url( bmw_logo_url() ), esc_attr( bmw_get( 'organizer' ) ) );
}

/** Meta description + Open Graph + schema. */
add_action( 'wp_head', function () {
	$desc = wp_strip_all_tags( bmw_get( 'description' ) );
	if ( ! $desc ) return;
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( bmw_get( 'event_name' ) ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( bmw_logo_url() ) . '">' . "\n";
	$schema = [ '@context' => 'https://schema.org', '@type' => 'SportsEvent', 'name' => bmw_get( 'event_name' ),
		'description' => $desc, 'organizer' => [ '@type' => 'Organization', 'name' => bmw_get( 'organizer' ) ],
		'location' => [ '@type' => 'Place', 'name' => bmw_get( 'start_point' ) ] ];
	if ( bmw_get( 'event_date' ) ) $schema['startDate'] = bmw_get( 'event_date' );
	echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
} );

function bmw_is_onepage() { return is_front_page() || is_page_template( 'page-templates/template-onepage.php' ); }

/** Hero video: uploaded file first, else direct URL. Only MP4 and WebM are accepted. Returns [url, mime] or null. */
function bmw_hero_video() {
	$types = [ 'mp4' => 'video/mp4', 'webm' => 'video/webm' ];
	if ( $id = (int) bmw_get( 'hero_video_id' ) ) {
		$mime = get_post_mime_type( $id ); $url = wp_get_attachment_url( $id );
		if ( $url && in_array( $mime, $types, true ) ) return [ $url, $mime ];
	}
	if ( $url = bmw_get( 'hero_video_url' ) ) {
		$ext = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( isset( $types[ $ext ] ) ) return [ $url, $types[ $ext ] ];
	}
	return null;
}
