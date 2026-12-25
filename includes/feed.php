<?php
/**
 * Keeps the chosen category out of the main blog feed.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the main query of the blog page is changed. Sliders, category pages, search, RSS and
 * the posts themselves stay as they are.
 *
 * @param WP_Query $query Query.
 */
function dlvs_hide_category( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() || $query->is_feed() ) {
		return;
	}
	$settings = dlvs_settings();
	if ( ! $settings['hide'] || ! $settings['category'] || ! term_exists( $settings['category'], 'category' ) ) {
		return;
	}
	$children = get_term_children( $settings['category'], 'category' );
	$ids      = array_merge(
		array_filter( (array) $query->get( 'category__not_in' ) ),
		array( $settings['category'] ),
		is_wp_error( $children ) ? array() : $children
	);
	$query->set( 'category__not_in', array_values( array_unique( array_map( 'intval', $ids ) ) ) );
}
add_action( 'pre_get_posts', 'dlvs_hide_category' );
