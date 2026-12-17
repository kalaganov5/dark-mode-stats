<?php
/**
 * Plugin Name:       Dark Mode Stats
 * Description:       Find out whether your site needs a dark theme: counts visitors whose system prefers dark mode and tells you if it's worth it. No cookies, no IP addresses.
 * Version:           0.3.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            kalaganov5
 * Author URI:        https://profiles.wordpress.org/kalaganov5/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dark-mode-stats
 * Domain Path:       /languages
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DARK_MODE_STATS_VERSION', '0.3.0' );
define( 'DARK_MODE_STATS_FILE', __FILE__ );
define( 'DARK_MODE_STATS_PATH', plugin_dir_path( __FILE__ ) );

require_once DARK_MODE_STATS_PATH . 'includes/class-dark-mode-stats-store.php';
require_once DARK_MODE_STATS_PATH . 'includes/class-dark-mode-stats-tracker.php';
require_once DARK_MODE_STATS_PATH . 'includes/class-dark-mode-stats-admin.php';

register_activation_hook( __FILE__, array( 'Dark_Mode_Stats_Store', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		Dark_Mode_Stats_Store::init();
		Dark_Mode_Stats_Tracker::init();
		if ( is_admin() ) {
			Dark_Mode_Stats_Admin::init();
		}
	}
);

add_action(
	'init',
	static function () {
		// Bundled translations; language packs from translate.wordpress.org take precedence.
		load_plugin_textdomain( 'dark-mode-stats', false, dirname( plugin_basename( DARK_MODE_STATS_FILE ) ) . '/languages' );
	}
);
