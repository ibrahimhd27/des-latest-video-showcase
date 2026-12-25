<?php
/**
 * Checking the channels in the background and keeping the last known videos.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'dlvs_check', 'dlvs_check_channels' );

/**
 * Removes every planned check.
 */
function dlvs_unschedule() {
	wp_unschedule_hook( 'dlvs_check' );
}

/**
 * Plans the checks according to the settings.
 */
function dlvs_reschedule() {
	dlvs_unschedule();
	$settings = dlvs_settings();
	if ( ! $settings['channels'] ) {
		return;
	}
	$first = new DateTime( sprintf( 'today %02d:00', $settings['hour'] ), wp_timezone() );
	$step  = array(
		'daily'      => '+1 day',
		'twicedaily' => '+12 hours',
		'hourly'     => '+1 hour',
	);
	if ( 'daily' !== $settings['frequency'] ) {
		$first->modify( '-1 day' );
	}
	while ( $first->getTimestamp() <= time() ) {
		$first->modify( $step[ $settings['frequency'] ] );
	}
	wp_schedule_event( $first->getTimestamp(), $settings['frequency'], 'dlvs_check' );
}

/**
 * Stored videos and results, by channel ID.
 *
 * @return array
 */
function dlvs_cache() {
	$cache = get_option( 'dlvs_cache', array() );
	return is_array( $cache ) ? $cache : array();
}

/**
 * Checks channels now. When YouTube does not answer, the stored videos stay and a retry is planned.
 *
 * @param string $only Optional channel ID; anything else means all channels.
 * @return bool Whether every channel answered.
 */
function dlvs_check_channels( $only = '' ) {
	$cache = dlvs_cache();
	$ids   = wp_list_pluck( dlvs_settings()['channels'], 'id' );
	$ok    = true;

	foreach ( $ids as $id ) {
		if ( dlvs_is_channel_id( $only ) && $only !== $id ) {
			continue;
		}
		$old   = isset( $cache[ $id ] ) && is_array( $cache[ $id ] ) ? $cache[ $id ] : array();
		$lists = dlvs_fetch_channel( $id, isset( $old['lists'] ) ? (array) $old['lists'] : array() );

		$old['checked'] = time();
		$old['ok']      = null === $lists ? 0 : 1;
		if ( null === $lists ) {
			$ok = false;
		} else {
			$old['lists'] = $lists;
		}
		$cache[ $id ] = $old;
	}

	update_option( 'dlvs_cache', array_intersect_key( $cache, array_flip( $ids ) ), false );

	if ( ! $ok && ! wp_next_scheduled( 'dlvs_check', array( 'retry' ) ) ) {
		wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'dlvs_check', array( 'retry' ) );
	}
	return $ok;
}

/**
 * Videos to show.
 *
 * @param string $channel Channel ID, or empty for all channels together.
 * @param string $type    long, shorts or all.
 * @param int    $count   How many.
 * @return array
 */
function dlvs_get_videos( $channel, $type, $count ) {
	$cache  = dlvs_cache();
	$videos = array();
	foreach ( dlvs_settings()['channels'] as $item ) {
		if ( ( '' !== $channel && $channel !== $item['id'] ) || empty( $cache[ $item['id'] ]['lists'][ $type ] ) ) {
			continue;
		}
		foreach ( (array) $cache[ $item['id'] ]['lists'][ $type ] as $video ) {
			$video['channel'] = $item['name'];
			$videos[]         = $video;
		}
	}
	usort(
		$videos,
		function ( $a, $b ) {
			return $b['time'] - $a['time'];
		}
	);
	return array_slice( $videos, 0, $count );
}
