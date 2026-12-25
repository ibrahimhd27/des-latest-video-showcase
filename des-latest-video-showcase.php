<?php
/**
 * Plugin Name:       DES Latest Video Showcase
 * Plugin URI:        https://github.com/ihalilduran-arch/des-latest-video-showcase
 * Description:       Shows the newest videos of your YouTube channels and keeps them up to date by itself, without an API key. Can also move one category out of the main blog feed into its own showcase list.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            DES
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       des-latest-video-showcase
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DLVS_VERSION', '1.0.0' );
define( 'DLVS_FILE', __FILE__ );
define( 'DLVS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DLVS_URL', plugin_dir_url( __FILE__ ) );

require_once DLVS_DIR . 'includes/settings.php';
require_once DLVS_DIR . 'includes/youtube.php';
require_once DLVS_DIR . 'includes/schedule.php';
require_once DLVS_DIR . 'includes/feed.php';
require_once DLVS_DIR . 'includes/render.php';
require_once DLVS_DIR . 'includes/blocks.php';

if ( is_admin() ) {
	require_once DLVS_DIR . 'includes/admin.php';
}

add_action(
	'init',
	function () {
		load_plugin_textdomain( 'des-latest-video-showcase', false, dirname( plugin_basename( DLVS_FILE ) ) . '/languages' );
	},
	1
);

register_activation_hook( __FILE__, 'dlvs_reschedule' );
register_deactivation_hook( __FILE__, 'dlvs_unschedule' );
