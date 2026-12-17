<?php
/**
 * Storage: a single table of "day × scheme" counters.
 * No personal data — only visit counts.
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the table and reads/writes the counters.
 */
final class Dark_Mode_Stats_Store {

	const DB_OPTION = 'dark_mode_stats_db_version';
	const SCHEMES   = array( 'dark', 'light', 'none' );

	/**
	 * Registers hooks.
	 */
	public static function init() {
		self::maybe_install();
		// Drop the table together with a deleted network site.
		add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_tables' ) );
	}

	/**
	 * Table name for the current site.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'dark_mode_stats';
	}

	/**
	 * Activation: on network activation in multisite, install on every site.
	 *
	 * @param bool $network_wide Whether the plugin is being network-activated.
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			// On large networks, looping over every site can time out; each site
			// then creates its table on its first request via maybe_install().
			if ( wp_is_large_network() ) {
				return;
			}
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( $site_id );
				self::install();
				restore_current_blog();
			}
			return;
		}
		self::install();
	}

	/**
	 * Creates or upgrades the table when missing or outdated (new network sites, plugin updates).
	 * The option is autoloaded, so this costs no query on normal requests.
	 */
	public static function maybe_install() {
		if ( get_option( self::DB_OPTION ) !== DARK_MODE_STATS_VERSION ) {
			self::install();
		}
	}

	/**
	 * Creates the table via dbDelta.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
  day date NOT NULL,
  scheme varchar(8) NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,scheme)
) {$charset};"
		);
		update_option( self::DB_OPTION, DARK_MODE_STATS_VERSION, true );
	}

	/**
	 * Adds the table to the list dropped when a network site is deleted.
	 *
	 * @param string[] $tables Table names.
	 * @return string[]
	 */
	public static function drop_tables( $tables ) {
		$tables[] = self::table();
		return $tables;
	}

	/**
	 * Increments today's counter for a scheme.
	 *
	 * @param string $scheme One of self::SCHEMES.
	 */
	public static function record( $scheme ) {
		global $wpdb;
		if ( ! in_array( $scheme, self::SCHEMES, true ) ) {
			return;
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomic counter in the plugin's own table.
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (day, scheme, hits) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is not user input.
				self::today(),
				$scheme
			)
		);
	}

	/**
	 * Totals over rows already read with daily(), so the page needs one query.
	 *
	 * @param array<string, array{dark:int,light:int,none:int}> $daily Result of daily().
	 * @return array{dark:int,light:int,none:int}
	 */
	public static function totals( $daily ) {
		$totals = array_fill_keys( self::SCHEMES, 0 );
		foreach ( $daily as $row ) {
			foreach ( self::SCHEMES as $scheme ) {
				$totals[ $scheme ] += $row[ $scheme ];
			}
		}
		return $totals;
	}

	/**
	 * Counters by day, newest first.
	 *
	 * @param string $from Start date, Y-m-d.
	 * @param string $to   End date, Y-m-d.
	 * @return array<string, array{dark:int,light:int,none:int}>
	 */
	public static function daily( $from, $to ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin report on the plugin's own table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT day, scheme, hits FROM {$table} WHERE day BETWEEN %s AND %s ORDER BY day DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is not user input.
				$from,
				$to
			)
		);

		$days = array();
		foreach ( (array) $rows as $row ) {
			if ( ! isset( $days[ $row->day ] ) ) {
				$days[ $row->day ] = array_fill_keys( self::SCHEMES, 0 );
			}
			if ( isset( $days[ $row->day ][ $row->scheme ] ) ) {
				$days[ $row->day ][ $row->scheme ] = (int) $row->hits;
			}
		}
		return $days;
	}

	/**
	 * First day with data.
	 *
	 * @return string|null Y-m-d, or null when there is no data.
	 */
	public static function first_day() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- no user input.
		return $wpdb->get_var( "SELECT MIN(day) FROM {$table}" );
	}

	/**
	 * Today's date in the site's time zone.
	 *
	 * @return string Y-m-d.
	 */
	public static function today() {
		return ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'Y-m-d' );
	}
}
