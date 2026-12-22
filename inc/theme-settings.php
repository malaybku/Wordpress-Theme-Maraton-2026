<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Defaults. Date, fee and race categories are deliberately blank: set them in the admin. */
function bmw_defaults() {
	return [
		'event_name'   => 'MARATHON-2026',
		'organizer'    => 'BANKURA MORNING WORKERS GROUP',
		'tagline'      => 'Run for Fitness. Run for Unity. Run for Bankura.',
		'event_year'   => '2026',
		'event_date'   => '',
		'reporting_time' => '',
		'start_time'   => '',
		'start_point'  => 'Bankura Zilla Parishad Auditorium',
		'finish_point' => 'Bankura Zilla Parishad Auditorium',
		'description'  => 'MARATHON-2026 by Bankura Morning Workers Group: a community run for fitness, unity and Bankura.',
		'about_bn'     => 'ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WORKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026। এই দৌড় শুধুমাত্র একটি প্রতিযোগিতা নয়, এটি সুস্থ জীবনযাপন, শৃঙ্খলা, ঐক্য এবং সামাজিক সম্প্রীতির এক অনন্য উদ্যোগ। আসুন, দৌড়ের মাধ্যমে গড়ে তুলি সুস্থ ও সচেতন সমাজ।',
		'race_categories' => '',
		'registration_fee' => '',
		'default_payment_status' => 'unpaid',
		'min_age'      => '',
		'tshirt_sizes' => 'S, M, L, XL, XXL',
		'reg_open'     => 1,
		'contact_email' => '', 'contact_phone' => '', 'contact_address' => 'Bankura, West Bengal, India',
		'facebook' => '', 'instagram' => '', 'youtube' => '',
		'footer_text'  => '',
		'reg_prefix' => 'BMWM26-', 'reg_start' => 1, 'reg_pad' => 5,
		'bib_prefix' => 'BMW-',   'bib_start' => 1001,
		'logo_id' => 0, 'favicon_id' => 0, 'hero_id' => 0, 'hero_video_id' => 0, 'hero_video_url' => '', 'about_image_id' => 0, 'form_docx_id' => 0, 'form_pdf_id' => 0,
	];
}

function bmw_settings() {
	static $cache = null;
	if ( null === $cache ) $cache = wp_parse_args( get_option( 'bmw_event', [] ), bmw_defaults() );
	return $cache;
}

function bmw_get( $key, $default = '' ) {
	$s = bmw_settings();
	return $s[ $key ] ?? $default;
}

function bmw_save_settings( array $in ) {
	$out  = [];
	$text = [ 'event_name','organizer','tagline','event_year','event_date','reporting_time','start_time','start_point','finish_point',
		'registration_fee','min_age','tshirt_sizes','contact_email','contact_phone','contact_address','reg_prefix','bib_prefix' ];
	foreach ( $text as $k ) $out[ $k ] = sanitize_text_field( wp_unslash( $in[ $k ] ?? '' ) );
	$default_payment_status = sanitize_key( $in['default_payment_status'] ?? '' );
	$out['default_payment_status'] = array_key_exists( $default_payment_status, bmw_pay_statuses() ) ? $default_payment_status : 'unpaid';
	foreach ( [ 'description','about_bn','race_categories','footer_text' ] as $k ) $out[ $k ] = sanitize_textarea_field( wp_unslash( $in[ $k ] ?? '' ) );
	foreach ( [ 'facebook','instagram','youtube','hero_video_url' ] as $k ) $out[ $k ] = esc_url_raw( wp_unslash( $in[ $k ] ?? '' ) );
	foreach ( [ 'reg_start','bib_start','reg_pad','logo_id','favicon_id','hero_id','hero_video_id','about_image_id','form_docx_id','form_pdf_id' ] as $k ) $out[ $k ] = absint( $in[ $k ] ?? 0 );
	$out['reg_open'] = empty( $in['reg_open'] ) ? 0 : 1;
	update_option( 'bmw_event', $out );
}

/** Race categories as array of [name, fee?]. One per line: "Name | Fee" */
function bmw_categories() {
	$rows = [];
	foreach ( preg_split( '/\r?\n/', (string) bmw_get( 'race_categories' ) ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) continue;
		$p = array_map( 'trim', explode( '|', $line ) );
		$rows[] = [ 'name' => $p[0], 'fee' => $p[1] ?? '' ];
	}
	return $rows;
}
