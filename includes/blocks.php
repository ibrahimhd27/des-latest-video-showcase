<?php
/**
 * Blocks and shortcodes.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'dlvs_register' );

/**
 * Registers files, blocks and shortcodes.
 */
function dlvs_register() {
	wp_register_style( 'dlvs-front', DLVS_URL . 'assets/front.css', array(), DLVS_VERSION );
	wp_register_script(
		'dlvs-front',
		DLVS_URL . 'assets/front.js',
		array(),
		DLVS_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_register_script(
		'dlvs-editor',
		DLVS_URL . 'assets/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		DLVS_VERSION,
		true
	);

	register_block_type(
		DLVS_DIR . 'blocks/videos',
		array(
			'render_callback' => function ( $attributes ) {
				return dlvs_render_videos( $attributes, true );
			},
		)
	);
	register_block_type(
		DLVS_DIR . 'blocks/showcase',
		array(
			'render_callback' => function ( $attributes ) {
				return dlvs_render_showcase( $attributes, true );
			},
		)
	);

	add_shortcode( 'des_videos', 'dlvs_shortcode_videos' );
	add_shortcode( 'des_showcase', 'dlvs_shortcode_showcase' );
}

add_action( 'enqueue_block_editor_assets', 'dlvs_editor_data' );

/**
 * Gives the editor the channel and category lists and the translated texts.
 */
function dlvs_editor_data() {
	$channels = array(
		array(
			'value' => '',
			'label' => __( 'All channels together', 'des-latest-video-showcase' ),
		),
	);
	foreach ( dlvs_settings()['channels'] as $channel ) {
		$channels[] = array(
			'value' => $channel['id'],
			'label' => $channel['name'],
		);
	}
	$categories = array(
		array(
			'value' => 0,
			'label' => __( 'The category in the settings', 'des-latest-video-showcase' ),
		),
	);
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) {
		$categories[] = array(
			'value' => $category->term_id,
			'label' => html_entity_decode( $category->name, ENT_QUOTES, 'UTF-8' ),
		);
	}
	$data = array(
		'channels'   => $channels,
		'categories' => $categories,
		'text'       => array(
			'settings' => __( 'Showcase settings', 'des-latest-video-showcase' ),
			'channel'  => __( 'Channel', 'des-latest-video-showcase' ),
			'type'     => __( 'Which videos', 'des-latest-video-showcase' ),
			'long'     => __( 'Full videos', 'des-latest-video-showcase' ),
			'shorts'   => __( 'Shorts', 'des-latest-video-showcase' ),
			'all'      => __( 'Everything', 'des-latest-video-showcase' ),
			'count'    => __( 'How many', 'des-latest-video-showcase' ),
			'title'    => __( 'Show the title', 'des-latest-video-showcase' ),
			'date'     => __( 'Show the channel and date', 'des-latest-video-showcase' ),
			'category' => __( 'Category', 'des-latest-video-showcase' ),
			'heading'  => __( 'Heading', 'des-latest-video-showcase' ),
			'look'     => __( 'Look', 'des-latest-video-showcase' ),
			'beads'    => __( 'String of beads', 'des-latest-video-showcase' ),
			'plain'    => __( 'Plain list', 'des-latest-video-showcase' ),
			'more'     => __( 'Show the "See all" link', 'des-latest-video-showcase' ),
		),
	);
	wp_add_inline_script( 'dlvs-editor', 'window.dlvsEditor = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/**
 * Reads a yes/no value of a shortcode.
 *
 * @param mixed $value Value.
 * @return bool
 */
function dlvs_yes( $value ) {
	return ! in_array( strtolower( (string) $value ), array( '', '0', 'no', 'false', 'off' ), true );
}

/**
 * [des_videos channel="UC…" type="long" count="1" title="yes" date="no"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function dlvs_shortcode_videos( $atts ) {
	$atts          = shortcode_atts(
		array(
			'channel' => '',
			'type'    => 'long',
			'count'   => 1,
			'title'   => 'yes',
			'date'    => 'no',
		),
		$atts,
		'des_videos'
	);
	$atts['title'] = dlvs_yes( $atts['title'] );
	$atts['date']  = dlvs_yes( $atts['date'] );
	return dlvs_render_videos( $atts );
}

/**
 * [des_showcase category="slug or ID" count="5" look="beads" heading="…" more="yes"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function dlvs_shortcode_showcase( $atts ) {
	$atts = shortcode_atts(
		array(
			'category' => '',
			'count'    => 5,
			'look'     => 'beads',
			'heading'  => '',
			'more'     => 'yes',
		),
		$atts,
		'des_showcase'
	);
	if ( '' !== $atts['category'] && ! ctype_digit( (string) $atts['category'] ) ) {
		$term = get_category_by_slug( $atts['category'] );
		if ( ! $term ) {
			return dlvs_notice( __( 'Choose a category for the showcase.', 'des-latest-video-showcase' ) );
		}
		$atts['category'] = $term->term_id;
	}
	$atts['more'] = dlvs_yes( $atts['more'] );
	return dlvs_render_showcase( $atts );
}
