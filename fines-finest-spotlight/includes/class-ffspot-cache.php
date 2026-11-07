<?php
/**
 * Cache flushing and the daily check for date changes.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps page caches in sync with what is current.
 */
class FFSPOT_Cache {

	const CRON_HOOK   = 'ffspot_daily_check';
	const LAST_OPTION = 'ffspot_last_cron_check';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'save_post_' . FFSPOT_POST_TYPE, array( __CLASS__, 'on_save' ), 99, 3 );
		add_action( 'trashed_post', array( __CLASS__, 'on_post_change' ), 10, 2 );
		add_action( 'untrashed_post', array( __CLASS__, 'on_post_change' ), 10, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'on_post_change' ), 10, 2 );
		add_action( 'update_option_' . FFSPOT_Settings::OPTION, array( __CLASS__, 'on_settings_change' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'daily_check' ) );
		add_action( 'init', array( __CLASS__, 'ensure_scheduled' ), 30 );
	}

	/**
	 * After a spotlight was saved.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 * @param bool    $update  Whether this is an update.
	 */
	public static function on_save( $post_id, $post, $update ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( 'auto-draft' === $post->post_status ) {
			return;
		}
		self::flush();
	}

	/**
	 * After a post was trashed, restored or deleted.
	 *
	 * @param int          $post_id Post ID.
	 * @param WP_Post|null $post    Post, when WordPress passes it.
	 */
	public static function on_post_change( $post_id, $post = null ) {
		$type = ( $post instanceof WP_Post ) ? $post->post_type : get_post_type( $post_id );
		if ( FFSPOT_POST_TYPE !== $type ) {
			return;
		}
		self::flush();
	}

	/**
	 * After the settings changed. Design and texts affect every page with a spotlight.
	 */
	public static function on_settings_change() {
		FFSPOT_Settings::reset_cache();
		self::flush();
	}

	/**
	 * Flushes the page caches of the common caching plugins, each only when present.
	 * Fires ffspot_flush_cache first so any other setup can hook in.
	 */
	public static function flush() {
		/**
		 * Fires when the plugin wants page caches cleared.
		 */
		do_action( 'ffspot_flush_cache' );

		// WP Super Cache.
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		// W3 Total Cache.
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		// LiteSpeed Cache.
		if ( defined( 'LSCWP_V' ) || class_exists( 'LiteSpeed\Purge' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook of LiteSpeed Cache.
		}
		// WP Rocket.
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		// WP Fastest Cache.
		if ( class_exists( 'WpFastestCache' ) ) {
			do_action( 'wpfc_clear_all_cache', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook of WP Fastest Cache.
		}
	}

	/**
	 * Timestamp of the next 00:05 in the timezone of the website.
	 *
	 * @return int
	 */
	public static function next_run_timestamp() {
		$now  = new DateTimeImmutable( 'now', wp_timezone() );
		$next = $now->setTime( 0, 5, 0 );
		if ( $next <= $now ) {
			$next = $next->modify( '+1 day' );
		}
		return $next->getTimestamp();
	}

	/**
	 * Schedules the next check as a single event. Rescheduling every day keeps 00:05 local
	 * even across daylight saving changes, which a fixed 24 hour interval would not.
	 */
	public static function schedule_next() {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}
		wp_schedule_single_event( self::next_run_timestamp(), self::CRON_HOOK );
	}

	/**
	 * Makes sure a check is scheduled, for example after a site migration.
	 */
	public static function ensure_scheduled() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			self::schedule_next();
		}
	}

	/**
	 * Removes the scheduled check.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Whether anything changed between the last check and today.
	 *
	 * An entry changes on its start date and on the day after its end date.
	 *
	 * @param array  $dates Array of array( 'from' => string, 'until' => string ).
	 * @param string $last  Last checked date Y-m-d.
	 * @param string $today Today Y-m-d.
	 * @return bool
	 */
	public static function has_change_between( $dates, $last, $today ) {
		foreach ( $dates as $pair ) {
			if ( '' !== $pair['from'] && $pair['from'] > $last && $pair['from'] <= $today ) {
				return true;
			}
			if ( '' !== $pair['until'] ) {
				$change = FFSPOT_Query::add_days( $pair['until'], 1 );
				if ( $change > $last && $change <= $today ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * The daily check. Flushes the cache when a season started or ended since the last run.
	 */
	public static function daily_check() {
		$today = FFSPOT_Query::today();
		$last  = (string) get_option( self::LAST_OPTION, '' );
		if ( '' === $last || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $last ) ) {
			$last = FFSPOT_Query::add_days( $today, -1 );
		}

		if ( $today > $last && self::has_change_between( FFSPOT_Query::boundary_dates(), $last, $today ) ) {
			self::flush();
		}

		update_option( self::LAST_OPTION, $today, false );
		self::schedule_next();
	}
}
