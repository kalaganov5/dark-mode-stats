<?php
/**
 * Updates from GitHub Releases, for copies installed from GitHub.
 *
 * Works through the "Update URI" header of the main plugin file (WordPress 5.8+):
 * WordPress then never asks WordPress.org about this plugin and calls the
 * update_plugins_github.com filter instead.
 *
 * The WordPress.org build (bin/build.sh wporg) leaves this file and the
 * Update URI header out, so that copy updates from WordPress.org as usual.
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks the latest GitHub release and feeds it to the WordPress updater.
 */
final class Dark_Mode_Stats_GitHub_Updater {

	const REPO      = 'kalaganov5/dark-mode-stats';
	const ASSET     = 'dark-mode-stats.zip';
	const SLUG      = 'dark-mode-stats';
	const CACHE_KEY = 'dark_mode_stats_github_release';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check_update' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder_name' ), 10, 4 );
		add_filter( 'auto_update_plugin', array( __CLASS__, 'auto_update' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear_cache' ), 10, 0 );
	}

	/**
	 * Plugin basename, e.g. dark-mode-stats/dark-mode-stats.php.
	 *
	 * @return string
	 */
	private static function basename() {
		return plugin_basename( DARK_MODE_STATS_FILE );
	}

	/**
	 * Latest release, cached for 12 hours (1 hour after a failed request).
	 *
	 * @param bool $force Skip the cache.
	 * @return array{version:string,package:string,url:string,notes:string,date:string}|null
	 */
	public static function latest( $force = false ) {
		$cached = $force ? false : get_site_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$release  = null;
		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'Dark-Mode-Stats/' . DARK_MODE_STATS_VERSION,
				),
			)
		);

		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) && ! empty( $data['tag_name'] ) && ! empty( $data['assets'] ) ) {
				foreach ( (array) $data['assets'] as $asset ) {
					if ( isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET === $asset['name'] ) {
						$release = array(
							'version' => ltrim( sanitize_text_field( $data['tag_name'] ), 'vV' ),
							'package' => esc_url_raw( $asset['browser_download_url'] ),
							'url'     => esc_url_raw( isset( $data['html_url'] ) ? $data['html_url'] : 'https://github.com/' . self::REPO ),
							'notes'   => isset( $data['body'] ) ? (string) $data['body'] : '',
							'date'    => isset( $data['published_at'] ) ? sanitize_text_field( $data['published_at'] ) : '',
						);
						break;
					}
				}
			}
		}

		// A failed check is cached as an empty array, so GitHub is not asked on every page load.
		set_site_transient( self::CACHE_KEY, $release ? $release : array(), $release ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $release;
	}

	/**
	 * Answers WordPress's update check for plugins whose Update URI is on github.com.
	 * Core puts the result in "update available" or "up to date" by itself, and the
	 * Plugins screen then shows the auto-update control.
	 *
	 * @param array|false $update      Update data from earlier callbacks, or false.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin basename.
	 * @return array|false
	 */
	public static function check_update( $update, $plugin_data, $plugin_file ) {
		if ( self::basename() !== $plugin_file || ! empty( $update ) ) {
			return $update;
		}
		$release = self::latest();
		if ( ! $release ) {
			return $update;
		}
		return array(
			'id'           => 'https://github.com/' . self::REPO,
			'slug'         => self::SLUG,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => '5.9',
			'requires_php' => '7.4',
		);
	}

	/**
	 * "View details" popup on the Plugins and Updates screens.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}
		$release = self::latest();
		if ( ! $release ) {
			return $result;
		}
		$notes = $release['notes'] ? '<pre style="white-space:pre-wrap">' . esc_html( $release['notes'] ) . '</pre>' : '';
		return (object) array(
			'name'          => 'Dark Mode Stats',
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => '<a href="https://profiles.wordpress.org/kalaganov5/">kalaganov5</a>',
			'homepage'      => 'https://github.com/' . self::REPO,
			'requires'      => '5.9',
			'requires_php'  => '7.4',
			'last_updated'  => $release['date'],
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => esc_html__( 'Find out whether your site needs a dark theme: counts visitors whose system prefers dark mode and tells you if it\'s worth it. No cookies, no IP addresses.', 'dark-mode-stats' ),
				'changelog'   => $notes,
			),
		);
	}

	/**
	 * Keeps the plugin's current folder name when the zip uses another one,
	 * so the plugin stays active after the update.
	 *
	 * @param string|WP_Error $source        Unpacked source folder.
	 * @param string          $remote_source Parent of the source folder.
	 * @param WP_Upgrader     $upgrader      Upgrader.
	 * @param array           $hook_extra    Extra data; 'plugin' holds the basename being updated.
	 * @return string|WP_Error
	 */
	public static function fix_folder_name( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;
		if ( is_wp_error( $source ) || empty( $hook_extra['plugin'] ) || self::basename() !== $hook_extra['plugin'] ) {
			return $source;
		}
		$wanted = trailingslashit( $remote_source ) . dirname( self::basename() ) . '/';
		if ( trailingslashit( $source ) === $wanted || ! $wp_filesystem ) {
			return $source;
		}
		return $wp_filesystem->move( $source, $wanted, true ) ? $wanted : $source;
	}

	/**
	 * Auto-updates on by default for copies installed from GitHub.
	 * Turn off with: add_filter( 'dark_mode_stats_auto_update', '__return_false' );
	 *
	 * @param bool|null $update Whether to update.
	 * @param object    $item   Update offer.
	 * @return bool|null
	 */
	public static function auto_update( $update, $item ) {
		if ( isset( $item->plugin ) && self::basename() === $item->plugin ) {
			/**
			 * Whether a copy installed from GitHub updates itself automatically.
			 *
			 * @param bool $enabled Default true.
			 */
			return (bool) apply_filters( 'dark_mode_stats_auto_update', true );
		}
		return $update;
	}

	/**
	 * Forgets the cached release after any update.
	 */
	public static function clear_cache() {
		delete_site_transient( self::CACHE_KEY );
	}
}
