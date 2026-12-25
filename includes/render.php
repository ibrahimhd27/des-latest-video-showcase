<?php
/**
 * HTML of the two showcases. Blocks and shortcodes both end up here.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the front end files where they are needed.
 */
function dlvs_enqueue_front() {
	wp_enqueue_style( 'dlvs-front' );
	wp_enqueue_script( 'dlvs-front' );
}

/**
 * Message that only people who can fix the problem see.
 *
 * @param string $text Text.
 * @return string
 */
function dlvs_notice( $text ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="dlvs-notice">' . esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=dlvs' ) ) . '">' . esc_html__( 'Open settings', 'des-latest-video-showcase' ) . '</a></p>';
}

/**
 * Wrapper attributes with the chosen colors.
 *
 * @param string $class_name Classes.
 * @param bool   $is_block   Whether a block is being rendered.
 * @return string
 */
function dlvs_wrapper( $class_name, $is_block ) {
	$settings = dlvs_settings();
	$style    = '--dlvs-accent:' . $settings['accent'] . ';--dlvs-highlight:' . $settings['highlight'];
	if ( $is_block ) {
		return get_block_wrapper_attributes(
			array(
				'class' => $class_name,
				'style' => $style,
			)
		);
	}
	return 'class="' . esc_attr( $class_name ) . '" style="' . esc_attr( $style ) . '"';
}

/**
 * Latest videos.
 *
 * @param array $args     channel, type, count, title, date.
 * @param bool  $is_block Whether a block is being rendered.
 * @return string
 */
function dlvs_render_videos( $args, $is_block = false ) {
	$channel = (string) $args['channel'];
	$type    = in_array( $args['type'], array( 'long', 'shorts', 'all' ), true ) ? $args['type'] : 'long';
	$count   = min( 12, max( 1, (int) $args['count'] ) );
	$videos  = dlvs_get_videos( $channel, $type, $count );
	if ( ! $videos ) {
		return dlvs_notice( __( 'There is no video to show here yet. Add a channel or check it now.', 'des-latest-video-showcase' ) );
	}
	dlvs_enqueue_front();

	$html = '';
	foreach ( $videos as $video ) {
		$url   = 'https://www.youtube.com/' . ( $video['short'] ? 'shorts/' : 'watch?v=' ) . $video['id'];
		$html .= '<li class="dlvs-video' . ( $video['short'] ? ' is-short' : '' ) . '">';
		$html .= '<a class="dlvs-player" href="' . esc_url( $url ) . '"' . ( $video['embed'] ? ' data-dlvs-video="' . esc_attr( $video['id'] ) . '"' : '' )
			/* translators: %s: video title */
			. ' aria-label="' . esc_attr( sprintf( __( 'Play video: %s', 'des-latest-video-showcase' ), $video['title'] ) ) . '">';
		$html .= '<img src="' . esc_url( 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg' ) . '" alt="" width="480" height="360" loading="lazy" decoding="async">';
		$html .= '<svg class="dlvs-play" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path class="dlvs-star" d="M20 0l5.9 5.9h8.2v8.2L40 20l-5.9 5.9v8.2h-8.2L20 40l-5.9-5.9H5.9v-8.2L0 20l5.9-5.9V5.9h8.2z"/><path fill="#fff" d="M16 13l12 7-12 7z"/></svg></a>';
		if ( $args['title'] ) {
			$html .= '<a class="dlvs-title" href="' . esc_url( $url ) . '">' . esc_html( $video['title'] ) . '</a>';
		}
		if ( $args['date'] ) {
			$html .= '<span class="dlvs-meta">' . esc_html( $video['channel'] ) . ' · <time datetime="' . esc_attr( gmdate( 'c', $video['time'] ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $video['time'] ) ) . '</time></span>';
		}
		$html .= '</li>';
	}
	return '<div ' . dlvs_wrapper( 'dlvs dlvs-videos' . ( 'shorts' === $type ? ' has-shorts' : '' ), $is_block ) . '><ul>' . $html . '</ul></div>';
}

/**
 * Showcase of the newest posts of a category.
 *
 * @param array $args     category, count, look, heading, more.
 * @param bool  $is_block Whether a block is being rendered.
 * @return string
 */
function dlvs_render_showcase( $args, $is_block = false ) {
	$category = absint( $args['category'] );
	if ( ! $category ) {
		$category = dlvs_settings()['category'];
	}
	$term = $category ? get_term( $category, 'category' ) : null;
	if ( ! $term || is_wp_error( $term ) ) {
		return dlvs_notice( __( 'Choose a category for the showcase.', 'des-latest-video-showcase' ) );
	}
	$posts = get_posts(
		array(
			'category'     => $term->term_id,
			'numberposts'  => min( 12, max( 1, (int) $args['count'] ) ),
			'post_status'  => 'publish',
			'has_password' => false,
		)
	);
	if ( ! $posts ) {
		return dlvs_notice( __( 'The chosen category has no published posts yet.', 'des-latest-video-showcase' ) );
	}
	dlvs_enqueue_front();

	$items = '';
	foreach ( $posts as $i => $post ) {
		$image = get_the_post_thumbnail(
			$post,
			'medium_large',
			array(
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => 0 === $i ? '(max-width: 600px) 100vw, 420px' : '160px',
			)
		);
		$text  = '<span class="dlvs-text"><span class="dlvs-title">' . esc_html( dlvs_decode( get_the_title( $post ) ) ) . '</span>'
			. '<time class="dlvs-meta" datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time></span>';
		$image = $image ? '<span class="dlvs-thumb">' . $image . '</span>' : '';

		$items .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . ( 0 === $i ? $image . $text : $text . $image ) . '</a></li>';
	}

	$look = 'plain' === $args['look'] ? 'plain' : 'beads';
	$html = '';
	if ( '' !== trim( (string) $args['heading'] ) ) {
		$html .= '<h2 class="dlvs-heading">' . esc_html( $args['heading'] ) . '</h2>';
	}
	$html .= '<ol>' . $items . '</ol>';
	if ( $args['more'] ) {
		$html .= '<a class="dlvs-more" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html__( 'See all', 'des-latest-video-showcase' ) . '</a>';
	}
	return '<section ' . dlvs_wrapper( 'dlvs dlvs-showcase is-' . $look, $is_block ) . '>' . $html . '</section>';
}
