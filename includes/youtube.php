<?php
/**
 * Talking to YouTube. Uses the public feeds, so no API key is needed.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET request to www.youtube.com.
 *
 * @param string $path Path and query, already encoded.
 * @return string|null Body, or null when the answer was not 200.
 */
function dlvs_youtube_get( $path ) {
	$response = wp_remote_get(
		'https://www.youtube.com/' . $path,
		array(
			'timeout' => 12,
			// Skips the cookie consent page shown to servers in the EU.
			'headers' => array( 'Cookie' => 'SOCS=CAI' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	return (string) wp_remote_retrieve_body( $response );
}

/**
 * Turns what the user typed into a YouTube path or a channel ID.
 *
 * Accepts @handle, a channel ID, or any youtube.com channel address.
 *
 * @param string $input User input.
 * @return array|null array( 'id' => … ) or array( 'path' => … ).
 */
function dlvs_parse_channel_input( $input ) {
	$input = trim( rawurldecode( (string) $input ) );
	if ( dlvs_is_channel_id( $input ) ) {
		return array( 'id' => $input );
	}
	$path = $input;
	if ( preg_match( '#^(?:https?://)?(?:www\.|m\.)?youtube\.com/(.+)$#i', $input, $m ) ) {
		$path = $m[1];
	} elseif ( 1 === preg_match( '#[/:\s]#', $input ) ) {
		return null;
	} elseif ( '' !== $input && '@' !== $input[0] ) {
		$path = '@' . $input;
	}
	$path = (string) preg_replace( '/[?#].*$/', '', $path );

	if ( preg_match( '#^channel/(UC[A-Za-z0-9_-]{22})(?:/|$)#', $path, $m ) ) {
		return array( 'id' => $m[1] );
	}
	if ( preg_match( '#^@([\p{L}\p{M}\p{N}._·-]{2,60})(?:/|$)#u', $path, $m ) ) {
		return array( 'path' => '@' . rawurlencode( $m[1] ) );
	}
	if ( preg_match( '#^(c|user)/([\p{L}\p{M}\p{N}._-]{2,100})(?:/|$)#u', $path, $m ) ) {
		return array( 'path' => $m[1] . '/' . rawurlencode( $m[2] ) );
	}
	return null;
}

/**
 * Finds a channel from user input.
 *
 * @param string $input User input.
 * @return array|WP_Error array( 'id' => …, 'name' => … ).
 */
function dlvs_find_channel( $input ) {
	$target = dlvs_parse_channel_input( $input );
	if ( ! $target ) {
		return new WP_Error( 'dlvs_input', __( 'This does not look like a YouTube channel. Write it like @channelname or paste the address of the channel page.', 'des-latest-video-showcase' ) );
	}
	if ( empty( $target['id'] ) ) {
		$html = dlvs_youtube_get( $target['path'] );
		if ( null === $html ) {
			return new WP_Error( 'dlvs_missing', __( 'YouTube did not return a channel with this name. Check the spelling and try again.', 'des-latest-video-showcase' ) );
		}
		if ( ! preg_match( '#<link rel="canonical" href="https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})"#', $html, $m )
			&& ! preg_match( '#"externalId":"(UC[A-Za-z0-9_-]{22})"#', $html, $m ) ) {
			return new WP_Error( 'dlvs_no_id', __( 'The channel page opened, but its ID could not be read. Try again with the channel ID, which starts with UC.', 'des-latest-video-showcase' ) );
		}
		$target['id'] = $m[1];
	}

	$xml = dlvs_youtube_get( 'feeds/videos.xml?channel_id=' . $target['id'] );
	if ( null === $xml ) {
		return new WP_Error( 'dlvs_no_feed', __( 'YouTube did not return a video list for this channel. Try again in a few minutes.', 'des-latest-video-showcase' ) );
	}
	$name = preg_match( '#<author>\s*<name>([^<]*)</name>#', $xml, $m ) ? dlvs_decode( $m[1] ) : $target['id'];
	return array(
		'id'   => $target['id'],
		'name' => $name,
	);
}

/**
 * Decodes XML text to plain text.
 *
 * @param string $text Text.
 * @return string
 */
function dlvs_decode( $text ) {
	return trim( wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES | ENT_XML1, 'UTF-8' ) ) );
}

/**
 * Reads the videos of one feed, newest first.
 *
 * @param string|null $xml Feed.
 * @return array|null Null when this is not a feed.
 */
function dlvs_parse_feed( $xml ) {
	if ( null === $xml || false === strpos( $xml, '<feed' ) ) {
		return null;
	}
	preg_match_all( '#<entry>.*?</entry>#s', $xml, $entries );
	$videos = array();
	foreach ( $entries[0] as $entry ) {
		if ( ! preg_match( '#<yt:videoId>([A-Za-z0-9_-]{11})</yt:videoId>#', $entry, $id )
			|| ! preg_match( '#<published>([^<]+)</published>#', $entry, $published ) ) {
			continue;
		}
		$videos[] = array(
			'id'    => $id[1],
			'title' => preg_match( '#<title>([^<]*)</title>#', $entry, $title ) ? dlvs_decode( $title[1] ) : '',
			'time'  => (int) strtotime( $published[1] ),
			'short' => (int) ( false !== strpos( $entry, 'youtube.com/shorts/' ) ),
			'embed' => 1,
		);
	}
	usort(
		$videos,
		function ( $a, $b ) {
			return $b['time'] - $a['time'];
		}
	);
	return $videos;
}

/**
 * Reads the newest videos of a channel.
 *
 * YouTube keeps separate lists for full videos (UULF) and Shorts (UUSH). They are not
 * documented, so when one is missing the general feed is filtered instead.
 *
 * @param string $channel_id Channel ID.
 * @param array  $previous   What was stored before.
 * @return array|null array( 'long' => …, 'shorts' => …, 'all' => … ), or null when YouTube gave nothing.
 */
function dlvs_fetch_channel( $channel_id, $previous = array() ) {
	$rest   = substr( $channel_id, 2 );
	$all    = dlvs_parse_feed( dlvs_youtube_get( 'feeds/videos.xml?channel_id=' . $channel_id ) );
	$long   = dlvs_parse_feed( dlvs_youtube_get( 'feeds/videos.xml?playlist_id=UULF' . $rest ) );
	$shorts = dlvs_parse_feed( dlvs_youtube_get( 'feeds/videos.xml?playlist_id=UUSH' . $rest ) );

	if ( null === $all && null === $long && null === $shorts ) {
		return null;
	}

	$lists = array(
		'all'    => $all,
		'long'   => $long,
		'shorts' => $shorts,
	);
	foreach ( $lists as $type => $videos ) {
		if ( null === $videos ) {
			$videos = array();
			foreach ( (array) $all as $video ) {
				if ( 'all' !== $type && ( 'shorts' === $type ) === (bool) $video['short'] ) {
					$videos[] = $video;
				}
			}
			if ( ! $videos && ! empty( $previous[ $type ] ) ) {
				$videos = $previous[ $type ];
			}
		}
		foreach ( $videos as $i => $video ) {
			$videos[ $i ]['short'] = 'all' === $type ? $video['short'] : (int) ( 'shorts' === $type );
		}
		$lists[ $type ] = array_slice( $videos, 0, 12 );
	}
	return dlvs_check_embedding( $lists );
}

/**
 * Marks videos whose owner does not allow playing on other sites. Those link to YouTube instead.
 *
 * @param array $lists Video lists.
 * @return array
 */
function dlvs_check_embedding( $lists ) {
	$checked = array();
	foreach ( $lists as $type => $videos ) {
		foreach ( array_slice( $videos, 0, 3 ) as $i => $video ) {
			$id = $video['id'];
			if ( ! isset( $checked[ $id ] ) ) {
				$response = wp_remote_get(
					'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( 'https://www.youtube.com/watch?v=' . $id ),
					array( 'timeout' => 8 )
				);
				// Only a clear "not allowed" counts; a timeout must not turn the player off.
				$checked[ $id ] = is_wp_error( $response ) || ! in_array( (int) wp_remote_retrieve_response_code( $response ), array( 401, 403 ), true ) ? 1 : 0;
			}
			$lists[ $type ][ $i ]['embed'] = $checked[ $id ];
		}
	}
	return $lists;
}
