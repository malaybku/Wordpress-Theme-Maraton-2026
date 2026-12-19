<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Atomic counter: UPDATE ... LAST_INSERT_ID(value+1) is race-safe on InnoDB. */
function bmw_next_counter( $name ) {
	global $wpdb;
	$t = $wpdb->prefix . 'bmw_counters';
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET value = LAST_INSERT_ID(value + 1) WHERE name = %s", $name ) );
	return (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
}

function bmw_next_registration_id() {
	$n = bmw_next_counter( 'registration' );
	return bmw_get( 'reg_prefix' ) . str_pad( (string) $n, max( 1, (int) bmw_get( 'reg_pad', 5 ) ), '0', STR_PAD_LEFT );
}

function bmw_bib_exists( $bib, $except_id = 0 ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bmw_participants WHERE bib_number = %s AND id <> %d", $bib, $except_id ) );
}

/** Next free BIB, skipping any number already assigned manually. */
function bmw_next_bib() {
	for ( $i = 0; $i < 1000; $i++ ) {
		$bib = bmw_get( 'bib_prefix' ) . bmw_next_counter( 'bib' );
		if ( ! bmw_bib_exists( $bib ) ) return $bib;
	}
	return null;
}

function bmw_calc_age( $dob ) {
	if ( ! $dob ) return null;
	try {
		$on = bmw_get( 'event_date' ) ?: 'today';
		return (int) ( new DateTime( $dob ) )->diff( new DateTime( $on ) )->y;
	} catch ( Exception $e ) { return null; }
}
