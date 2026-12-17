<?php
/**
 * Collection: the front-end script and the REST endpoint it reports the scheme to.
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the tracker and receives its hits.
 */
final class Dark_Mode_Stats_Tracker {

	const REST_NAMESPACE = 'dark-mode-stats/v1';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Registers POST /dark-mode-stats/v1/hit.
	 *
	 * The endpoint is public by design: visitors are anonymous and pages are often
	 * cached, so a nonce cannot be used. Abuse is limited in hit() instead.
	 */
	public static function register_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/hit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'hit' ),
				'args'                => array(
					'scheme' => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => Dark_Mode_Stats_Store::SCHEMES,
					),
				),
			)
		);
	}

	/**
	 * Records one hit.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function hit( WP_REST_Request $request ) {
		if ( ! self::is_same_site( $request ) ) {
			return new WP_Error( 'dark_mode_stats_origin', __( 'Cross-site requests are not counted.', 'dark-mode-stats' ), array( 'status' => 403 ) );
		}
		if ( ! self::within_ip_limit() ) {
			return new WP_Error( 'dark_mode_stats_limit', __( 'Daily limit reached.', 'dark-mode-stats' ), array( 'status' => 429 ) );
		}
		Dark_Mode_Stats_Store::record( $request->get_param( 'scheme' ) );
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Browsers send Origin (or at least Referer) with sendBeacon; requests from
	 * other sites or without either header are not counted.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	private static function is_same_site( WP_REST_Request $request ) {
		$source = $request->get_header( 'origin' );
		if ( ! $source || 'null' === $source ) {
			$source = $request->get_header( 'referer' );
		}
		if ( ! $source ) {
			return false;
		}
		$host = wp_parse_url( $source, PHP_URL_HOST );
		if ( ! $host ) {
			return false;
		}
		/**
		 * Hosts whose pages may report hits (e.g. extra language domains).
		 *
		 * @param string[] $hosts Default: the host of home_url().
		 */
		$allowed = (array) apply_filters( 'dark_mode_stats_allowed_hosts', array( wp_parse_url( home_url(), PHP_URL_HOST ) ) );
		return in_array( strtolower( $host ), array_map( 'strtolower', array_filter( $allowed ) ), true );
	}

	/**
	 * Optional per-IP daily cap, off by default because sites behind a proxy or CDN
	 * may see every visitor with the same REMOTE_ADDR. Enable with:
	 * add_filter( 'dark_mode_stats_hits_per_ip', fn() => 20 );
	 * Only a salted hash of the IP is kept, in a transient that expires within a day.
	 *
	 * @return bool
	 */
	private static function within_ip_limit() {
		/**
		 * Maximum hits counted per IP address per day. 0 disables the limit.
		 *
		 * @param int $limit Default 0.
		 */
		$limit = (int) apply_filters( 'dark_mode_stats_hits_per_ip', 0 );
		if ( $limit <= 0 || empty( $_SERVER['REMOTE_ADDR'] ) ) {
			return true;
		}
		$ip    = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		$key   = 'dark_mode_stats_' . substr( wp_hash( $ip . '|' . Dark_Mode_Stats_Store::today() ), 0, 24 );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, DAY_IN_SECONDS );
		return true;
	}

	/**
	 * Enqueues the tracker on the front end.
	 */
	public static function enqueue() {
		// Visits by authors and administrators are not counted.
		if ( current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script(
			'dark-mode-stats',
			plugins_url( 'assets/tracker.js', DARK_MODE_STATS_FILE ),
			array(),
			DARK_MODE_STATS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'dark-mode-stats',
			'window.darkModeStatsEndpoint = ' . wp_json_encode( rest_url( self::REST_NAMESPACE . '/hit' ) ) . ';',
			'before'
		);
	}
}
