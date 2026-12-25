<?php
/**
 * Settings: defaults, reading and cleaning.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function dlvs_defaults() {
	return array(
		'channels'  => array(), // List of array( 'id' => 'UC…', 'name' => '…' ).
		'frequency' => 'daily',
		'hour'      => 21,
		'category'  => 0,
		'hide'      => 0,
		'accent'    => '#1d5b46',
		'highlight' => '#d9962e',
	);
}

/**
 * Current settings, always complete and clean.
 *
 * @return array
 */
function dlvs_settings() {
	return dlvs_clean_settings( (array) get_option( 'dlvs_settings', array() ) );
}

/**
 * Cleans a settings array.
 *
 * @param array $in Raw settings.
 * @return array
 */
function dlvs_clean_settings( $in ) {
	$in  = array_merge( dlvs_defaults(), $in );
	$out = dlvs_defaults();

	foreach ( (array) $in['channels'] as $channel ) {
		if ( is_array( $channel ) && isset( $channel['id'] ) && dlvs_is_channel_id( $channel['id'] ) ) {
			$name                              = isset( $channel['name'] ) ? sanitize_text_field( $channel['name'] ) : '';
			$out['channels'][ $channel['id'] ] = array(
				'id'   => $channel['id'],
				'name' => '' !== $name ? $name : $channel['id'],
			);
		}
	}
	$out['channels'] = array_values( $out['channels'] );

	if ( in_array( $in['frequency'], array( 'daily', 'twicedaily', 'hourly' ), true ) ) {
		$out['frequency'] = $in['frequency'];
	}
	$out['hour']     = min( 23, max( 0, (int) $in['hour'] ) );
	$out['category'] = absint( $in['category'] );
	$out['hide']     = empty( $in['hide'] ) ? 0 : 1;

	foreach ( array( 'accent', 'highlight' ) as $key ) {
		$color = is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
		if ( $color ) {
			$out[ $key ] = $color;
		}
	}
	return $out;
}

/**
 * Whether a value looks like a YouTube channel ID.
 *
 * @param mixed $id Value.
 * @return bool
 */
function dlvs_is_channel_id( $id ) {
	return is_string( $id ) && 1 === preg_match( '/^UC[A-Za-z0-9_-]{22}$/D', $id );
}
