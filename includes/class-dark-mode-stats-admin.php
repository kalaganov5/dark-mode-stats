<?php
/**
 * "Dashboard → Dark Mode" page: a verdict on whether a dark theme is worth it,
 * totals and a daily breakdown for a chosen period.
 *
 * @package Dark_Mode_Stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen, plugin action link and privacy policy text.
 */
final class Dark_Mode_Stats_Admin {

	const PAGE   = 'dark-mode-stats';
	const COLORS = array(
		'dark'  => '#1d2327',
		'light' => '#f0c33c',
		'none'  => '#c3c4c7',
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DARK_MODE_STATS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Period presets.
	 *
	 * @return array<string, string>
	 */
	private static function presets() {
		return array(
			'7'   => __( '7 days', 'dark-mode-stats' ),
			'30'  => __( '30 days', 'dark-mode-stats' ),
			'90'  => __( '90 days', 'dark-mode-stats' ),
			'365' => __( 'Year', 'dark-mode-stats' ),
			'all' => __( 'All time', 'dark-mode-stats' ),
		);
	}

	/**
	 * Scheme labels.
	 *
	 * @return array<string, string>
	 */
	private static function labels() {
		return array(
			'dark'  => __( 'Dark', 'dark-mode-stats' ),
			'light' => __( 'Light', 'dark-mode-stats' ),
			'none'  => __( 'No preference', 'dark-mode-stats' ),
		);
	}

	/**
	 * Adds the page under Dashboard.
	 */
	public static function menu() {
		add_submenu_page(
			'index.php',
			__( 'Dark Mode Stats', 'dark-mode-stats' ),
			__( 'Dark Mode', 'dark-mode-stats' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Adds a "Statistics" link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift(
				$links,
				sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'index.php?page=' . self::PAGE ) ),
					esc_html__( 'Statistics', 'dark-mode-stats' )
				)
			);
		}
		return $links;
	}

	/**
	 * Suggested text for Settings → Privacy.
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'Dark Mode Stats', 'dark-mode-stats' ),
			wp_kses_post(
				wpautop(
					__( 'When you visit this site, a script checks whether your browser prefers a dark or light color scheme and sends only that value to this site, at most once a day. It stores the date of the last report in your browser\'s localStorage so the same browser is not counted twice. The site keeps only daily totals per color scheme; no cookies, IP addresses or other identifiers are stored, and nothing is sent to third parties.', 'dark-mode-stats' )
				)
			)
		);
	}

	/**
	 * Period from the URL: a preset (?range=30) or custom dates (?from=&to=).
	 *
	 * @return array{0:string,1:string,2:string} From, to, active preset key or "custom".
	 */
	private static function period() {
		$today = Dark_Mode_Stats_Store::today();
		$from  = self::date_param( 'from' );
		$to    = self::date_param( 'to' );
		$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.

		if ( '' === $range && ( $from || $to ) ) {
			$from = $from ? $from : $today;
			$to   = $to ? $to : $today;
			if ( $from > $to ) {
				list( $from, $to ) = array( $to, $from );
			}
			return array( $from, $to, 'custom' );
		}

		if ( 'all' === $range ) {
			$first = Dark_Mode_Stats_Store::first_day();
			return array( $first ? $first : $today, $today, 'all' );
		}

		$range = array_key_exists( $range, self::presets() ) ? $range : '30';
		$from  = ( new DateTimeImmutable( $today, wp_timezone() ) )
			->modify( '-' . ( (int) $range - 1 ) . ' days' )
			->format( 'Y-m-d' );
		return array( $from, $today, $range );
	}

	/**
	 * A valid Y-m-d date from the query string, or ''.
	 *
	 * @param string $name Parameter name.
	 * @return string
	 */
	private static function date_param( $name ) {
		$value = isset( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		$date  = DateTime::createFromFormat( '!Y-m-d', $value );
		return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/**
	 * Share in percent, one decimal.
	 *
	 * @param int $part  Part.
	 * @param int $total Total.
	 * @return float
	 */
	private static function percent( $part, $total ) {
		return $total ? round( 100 * $part / $total, 1 ) : 0.0;
	}

	/**
	 * Localized percent string.
	 *
	 * @param int $part  Part.
	 * @param int $total Total.
	 * @return string
	 */
	private static function percent_label( $part, $total ) {
		/* translators: %s: percentage number. */
		return sprintf( __( '%s%%', 'dark-mode-stats' ), number_format_i18n( self::percent( $part, $total ), 1 ) );
	}

	/**
	 * Renders the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		list( $from, $to, $active ) = self::period();
		$daily                      = Dark_Mode_Stats_Store::daily( $from, $to );
		$totals                     = Dark_Mode_Stats_Store::totals( $daily );
		$total                      = array_sum( $totals );

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Dark Mode Stats', 'dark-mode-stats' ) . '</h1>';
		self::render_filters( $from, $to, $active );
		self::render_verdict( $totals['dark'], $total );
		self::render_summary( $totals, $total );
		self::render_table( $daily );
		echo '<p class="description">' . esc_html__( 'A visitor is a browser, counted at most once a day. Visits by users who can edit posts are not counted.', 'dark-mode-stats' ) . '</p>';
		echo '</div>';
	}

	/**
	 * 95% Wilson score interval for a share, in percent.
	 *
	 * @param int $part  Successes.
	 * @param int $total Trials.
	 * @return array{0:float,1:float} Low and high bound.
	 */
	private static function interval( $part, $total ) {
		$z      = 1.96;
		$p      = $part / $total;
		$denom  = 1 + $z * $z / $total;
		$center = ( $p + $z * $z / ( 2 * $total ) ) / $denom;
		$margin = $z * sqrt( $p * ( 1 - $p ) / $total + $z * $z / ( 4 * $total * $total ) ) / $denom;
		return array( max( 0, $center - $margin ) * 100, min( 1, $center + $margin ) * 100 );
	}

	/**
	 * The answer to "do my visitors need a dark theme?" for the chosen period.
	 *
	 * @param int $dark  Visitors with a dark preference.
	 * @param int $total All visitors.
	 */
	private static function render_verdict( $dark, $total ) {
		/**
		 * Minimum visitors before a verdict is shown.
		 *
		 * @param int $min Default 100.
		 */
		$min = max( 1, (int) apply_filters( 'dark_mode_stats_min_sample', 100 ) );

		if ( $total < $min ) {
			$class   = 'notice-info';
			$title   = __( 'Not enough data yet', 'dark-mode-stats' );
			$message = sprintf(
				/* translators: 1: visitors counted so far, 2: visitors needed. */
				__( '%1$s visitors counted in this period. A verdict appears from %2$s visitors; pick a longer period or check back later.', 'dark-mode-stats' ),
				number_format_i18n( $total ),
				number_format_i18n( $min )
			);
		} else {
			list( $low, $high ) = self::interval( $dark, $total );
			$share              = 100 * $dark / $total;
			$one_in             = $dark ? max( 1, (int) round( $total / $dark ) ) : 0;

			if ( $share >= 30 ) {
				$class = 'notice-success';
				$title = __( 'A dark theme is worth it', 'dark-mode-stats' );
			} elseif ( $share >= 15 ) {
				$class = 'notice-warning';
				$title = __( 'A dark theme is worth considering', 'dark-mode-stats' );
			} else {
				$class = 'notice-info';
				$title = __( 'A dark theme is a low priority', 'dark-mode-stats' );
			}

			$message = sprintf(
				/* translators: 1: dark share in percent, 2: lower bound, 3: upper bound, 4: number of visitors. */
				__( '%1$s%% of visitors have dark mode turned on in their system (likely between %2$s%% and %3$s%%, based on %4$s visitors).', 'dark-mode-stats' ),
				number_format_i18n( $share, 1 ),
				number_format_i18n( $low, 1 ),
				number_format_i18n( $high, 1 ),
				number_format_i18n( $total )
			);
			if ( $one_in ) {
				$message .= ' ' . sprintf(
					/* translators: %s: N in "one visitor in N". */
					__( 'With a dark theme, about one visitor in %s would see your site in the colors they chose.', 'dark-mode-stats' ),
					number_format_i18n( $one_in )
				);
			}
		}

		printf(
			'<div class="notice %s inline" style="max-width:720px;margin:0 0 16px"><p><strong>%s</strong></p><p>%s</p></div>',
			esc_attr( $class ),
			esc_html( $title ),
			esc_html( $message )
		);
	}

	/**
	 * Preset links and the custom date form.
	 *
	 * @param string $from   Start date.
	 * @param string $to     End date.
	 * @param string $active Active preset key.
	 */
	private static function render_filters( $from, $to, $active ) {
		$base = admin_url( 'index.php?page=' . self::PAGE );
		echo '<ul class="subsubsub" style="float:none">';
		$links = array();
		foreach ( self::presets() as $key => $label ) {
			$current = ( (string) $key === $active ) ? ' class="current" aria-current="page"' : '';
			$links[] = sprintf( '<li><a href="%s"%s>%s</a>', esc_url( add_query_arg( 'range', $key, $base ) ), $current, esc_html( $label ) );
		}
		echo implode( ' | </li>', $links ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
		echo '</ul>';

		echo '<form method="get" style="margin:8px 0 20px">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '">';
		printf(
			'<label>%s <input type="date" name="from" value="%s"></label> ',
			esc_html__( 'From', 'dark-mode-stats' ),
			esc_attr( $from )
		);
		printf(
			'<label>%s <input type="date" name="to" value="%s"></label> ',
			esc_html__( 'to', 'dark-mode-stats' ),
			esc_attr( $to )
		);
		submit_button( __( 'Show', 'dark-mode-stats' ), 'secondary', '', false );
		echo '</form>';
	}

	/**
	 * Summary cards and the share bar.
	 *
	 * @param array<string,int> $totals Totals per scheme.
	 * @param int               $total  Sum of totals.
	 */
	private static function render_summary( $totals, $total ) {
		echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px">';
		self::card( __( 'Total visitors', 'dark-mode-stats' ), number_format_i18n( $total ), '' );
		foreach ( self::labels() as $scheme => $label ) {
			self::card( $label, number_format_i18n( $totals[ $scheme ] ), self::percent_label( $totals[ $scheme ], $total ) );
		}
		echo '</div>';

		if ( ! $total ) {
			echo '<p>' . esc_html__( 'No data for this period.', 'dark-mode-stats' ) . '</p>';
			return;
		}
		echo '<div role="img" aria-label="' . esc_attr__( 'Share of color schemes', 'dark-mode-stats' ) . '" style="display:flex;height:14px;max-width:720px;border-radius:7px;overflow:hidden;margin-bottom:20px">';
		foreach ( self::labels() as $scheme => $label ) {
			printf(
				'<div title="%s" style="width:%s%%;background:%s"></div>',
				esc_attr( $label . ': ' . self::percent_label( $totals[ $scheme ], $total ) ),
				esc_attr( (string) self::percent( $totals[ $scheme ], $total ) ),
				esc_attr( self::COLORS[ $scheme ] )
			);
		}
		echo '</div>';
	}

	/**
	 * One summary card.
	 *
	 * @param string $title Title.
	 * @param string $value Value.
	 * @param string $note  Note under the value.
	 */
	private static function card( $title, $value, $note ) {
		printf(
			'<div class="card" style="margin:0;min-width:150px;padding:12px 16px"><div>%s</div><div style="font-size:24px;font-weight:600;margin-top:4px">%s</div><div class="description">%s</div></div>',
			esc_html( $title ),
			esc_html( $value ),
			esc_html( $note )
		);
	}

	/**
	 * Daily breakdown table.
	 *
	 * @param array<string, array<string,int>> $daily Counters by day.
	 */
	private static function render_table( $daily ) {
		if ( ! $daily ) {
			return;
		}
		echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th scope="col">' . esc_html__( 'Day', 'dark-mode-stats' ) . '</th>';
		foreach ( self::labels() as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '<th scope="col">' . esc_html__( 'Dark share', 'dark-mode-stats' ) . '</th></tr></thead><tbody>';
		$format = get_option( 'date_format' );
		foreach ( $daily as $day => $row ) {
			echo '<tr><td>' . esc_html( date_i18n( $format, strtotime( $day ) ) ) . '</td>';
			foreach ( array_keys( self::labels() ) as $scheme ) {
				echo '<td>' . esc_html( number_format_i18n( $row[ $scheme ] ) ) . '</td>';
			}
			echo '<td>' . esc_html( self::percent_label( $row['dark'], array_sum( $row ) ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
