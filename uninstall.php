<?php
/**
 * Removes everything the plugin stored. Posts, categories and media are never touched.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dlvs_settings' );
delete_option( 'dlvs_cache' );
wp_unschedule_hook( 'dlvs_check' );
