<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bmw_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$p = $wpdb->prefix . 'bmw_';
	$c = $wpdb->get_charset_collate();

	$sql = [];
	$sql[] = "CREATE TABLE {$p}participants (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		registration_id VARCHAR(32) NOT NULL,
		bib_number VARCHAR(32) NULL,
		full_name VARCHAR(190) NOT NULL,
		bib_name VARCHAR(60) NULL,
		date_of_birth DATE NULL,
		age SMALLINT UNSIGNED NULL,
		gender VARCHAR(20) NULL,
		blood_group VARCHAR(8) NULL,
		government_id_number VARCHAR(64) NULL,
		mobile_number VARCHAR(20) NULL,
		email VARCHAR(190) NULL,
		emergency_contact_name VARCHAR(190) NULL,
		emergency_relationship VARCHAR(60) NULL,
		emergency_phone VARCHAR(20) NULL,
		residential_address TEXT NULL,
		medical_conditions TEXT NULL,
		race_category VARCHAR(100) NULL,
		t_shirt_size VARCHAR(10) NULL,
		estimated_finish_time VARCHAR(20) NULL,
		previous_timing_link VARCHAR(255) NULL,
		running_club VARCHAR(190) NULL,
		guardian_name VARCHAR(190) NULL,
		guardian_relationship VARCHAR(60) NULL,
		guardian_mobile VARCHAR(20) NULL,
		guardian_id_number VARCHAR(64) NULL,
		guardian_presence TINYINT(1) NOT NULL DEFAULT 0,
		declaration_accepted TINYINT(1) NOT NULL DEFAULT 0,
		registration_status VARCHAR(20) NOT NULL DEFAULT 'pending',
		payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
		registration_fee DECIMAL(10,2) NULL,
		admin_remarks TEXT NULL,
		created_by BIGINT UNSIGNED NULL,
		user_id BIGINT UNSIGNED NULL,
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY registration_id (registration_id),
		UNIQUE KEY bib_number (bib_number),
		KEY mobile_number (mobile_number),
		KEY full_name (full_name(100)),
		KEY race_category (race_category),
		KEY registration_status (registration_status),
		KEY user_id (user_id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}documents (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		participant_id BIGINT UNSIGNED NOT NULL,
		document_type VARCHAR(40) NOT NULL,
		original_filename VARCHAR(255) NOT NULL,
		storage_path VARCHAR(255) NOT NULL,
		file_type VARCHAR(100) NOT NULL,
		file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
		uploaded_by BIGINT UNSIGNED NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY participant_id (participant_id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}events (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		event_name VARCHAR(190) NOT NULL,
		event_year SMALLINT UNSIGNED NULL,
		event_date DATE NULL,
		settings LONGTEXT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}routes (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		sequence_no SMALLINT UNSIGNED NOT NULL,
		name VARCHAR(190) NOT NULL,
		description TEXT NULL,
		latitude DECIMAL(10,7) NULL,
		longitude DECIMAL(10,7) NULL,
		marker_type VARCHAR(12) NOT NULL DEFAULT 'via',
		is_provisional TINYINT(1) NOT NULL DEFAULT 1,
		PRIMARY KEY  (id),
		KEY sequence_no (sequence_no)
	) $c;";
	$sql[] = "CREATE TABLE {$p}categories (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		name VARCHAR(100) NOT NULL,
		distance_km DECIMAL(6,2) NULL,
		fee DECIMAL(10,2) NULL,
		min_age SMALLINT UNSIGNED NULL,
		sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY  (id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}payments (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		participant_id BIGINT UNSIGNED NOT NULL,
		amount DECIMAL(10,2) NULL,
		method VARCHAR(40) NULL,
		transaction_id VARCHAR(100) NULL,
		status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
		paid_at DATETIME NULL,
		recorded_by BIGINT UNSIGNED NULL,
		PRIMARY KEY  (id),
		KEY participant_id (participant_id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}receipts (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		participant_id BIGINT UNSIGNED NOT NULL,
		receipt_number VARCHAR(40) NOT NULL,
		receipt_path VARCHAR(255) NULL,
		verify_token VARCHAR(40) NOT NULL,
		generated_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY receipt_number (receipt_number),
		UNIQUE KEY verify_token (verify_token),
		KEY participant_id (participant_id)
	) $c;";
	$sql[] = "CREATE TABLE {$p}counters (
		name VARCHAR(40) NOT NULL,
		value BIGINT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY  (name)
	) $c;";
	$sql[] = "CREATE TABLE {$p}audit_logs (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		user_id BIGINT UNSIGNED NULL,
		action VARCHAR(60) NOT NULL,
		object_type VARCHAR(40) NULL,
		object_id BIGINT UNSIGNED NULL,
		details VARCHAR(255) NULL,
		ip_address VARCHAR(45) NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY object (object_type, object_id)
	) $c;";

	foreach ( $sql as $q ) dbDelta( $q );

	// Counters: store the LAST issued number (start - 1). Atomic increment is added in stage 2.
	$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$p}counters (name, value) VALUES ('registration', %d), ('bib', %d), ('receipt', 0)",
		max( 0, (int) bmw_get( 'reg_start' ) - 1 ), max( 0, (int) bmw_get( 'bib_start' ) - 1 ) ) );

	bmw_seed_route();
	update_option( 'bmw_db_version', BMW_DB_VERSION );
}

/**
 * Seeds the official stop sequence only. Coordinates are intentionally NULL (provisional):
 * set verified coordinates in the Marathon Route admin screen (stage 4).
 */
function bmw_seed_route() {
	global $wpdb;
	$t = $wpdb->prefix . 'bmw_routes';
	if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ) > 0 ) return;
	$stops = [ 'Bankura Zilla Parishad Auditorium', 'Bhairobthan', 'Lokepur', 'Rajagram Bridge', 'Puabagan', 'Dhaldanga',
		'Keranibandh Bypass', 'Lakhatora Bypass', 'Satighat', 'Junbedia Bypass', 'Bankura Zilla Parishad Auditorium' ];
	foreach ( $stops as $i => $name ) {
		$wpdb->insert( $t, [ 'sequence_no' => $i + 1, 'name' => $name,
			'description' => ( $i === count( $stops ) - 1 ) ? 'Via Pratapbagan Main Road' : '',
			'marker_type' => $i === 0 ? 'start' : ( $i === count( $stops ) - 1 ? 'finish' : 'via' ),
			'is_provisional' => 1 ] );
	}
}

/** Migration-safe: re-run dbDelta when the schema version changes. */
add_action( 'init', function () {
	if ( get_option( 'bmw_db_version' ) !== BMW_DB_VERSION ) { bmw_create_tables(); bmw_register_roles(); }
} );
