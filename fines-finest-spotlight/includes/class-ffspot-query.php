<?php
/**
 * Status logic (current, archive, scheduled) and the item query.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides what is current, what is scheduled and what belongs to the review.
 */
class FFSPOT_Query {

	const CURRENT   = 'current';
	const ARCHIVE   = 'archive';
	const SCHEDULED = 'scheduled';

	/**
	 * Today's date in the timezone of the website, as Y-m-d.
	 *
	 * @return string
	 */
	public static function today() {
		$today = wp_date( 'Y-m-d' );
		/**
		 * Filters the date the plugin treats as "today" (Y-m-d). Useful for tests.
		 *
		 * @param string $today Today in the site timezone.
		 */
		return apply_filters( 'ffspot_today', $today );
	}

	/**
	 * The status of an entry. Pure function, no WordPress needed.
	 *
	 * Rules:
	 * - Without the "current" flag the entry is in the review (archive).
	 * - With the flag and a start date in the future it is scheduled and shown nowhere.
	 * - With the flag and an end date in the past it is in the review.
	 * - Otherwise it is current.
	 *
	 * @param bool   $is_current The "current" flag.
	 * @param string $from       Start date Y-m-d or ''.
	 * @param string $until      End date Y-m-d or ''.
	 * @param string $today      Today Y-m-d.
	 * @return string One of the class constants.
	 */
	public static function status( $is_current, $from, $until, $today ) {
		if ( ! $is_current ) {
			return self::ARCHIVE;
		}
		if ( '' !== $from && $from > $today ) {
			return self::SCHEDULED;
		}
		if ( '' !== $until && $until < $today ) {
			return self::ARCHIVE;
		}
		return self::CURRENT;
	}

	/**
	 * Status of a post.
	 *
	 * @param int         $post_id Post ID.
	 * @param string|null $today   Optional date override.
	 * @return string
	 */
	public static function status_of_post( $post_id, $today = null ) {
		$fields = FFSPOT_Post_Type::get_fields( $post_id );
		if ( null === $today ) {
			$today = self::today();
		}
		return self::status( $fields['current'], $fields['from'], $fields['until'], $today );
	}

	/**
	 * Adds days to a Y-m-d date without touching timezones.
	 *
	 * @param string $date Y-m-d.
	 * @param int    $days Days to add (negative allowed).
	 * @return string
	 */
	public static function add_days( $date, $days ) {
		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, new DateTimeZone( 'UTC' ) );
		if ( ! $dt ) {
			return $date;
		}
		return $dt->modify( ( $days >= 0 ? '+' : '' ) . (int) $days . ' days' )->format( 'Y-m-d' );
	}

	/**
	 * Published spotlights, ordered by menu_order then date, optionally filtered by category.
	 *
	 * @param string $category Comma separated category slugs or ''.
	 * @return WP_Post[]
	 */
	public static function all_published( $category = '' ) {
		$args = array(
			'post_type'              => FFSPOT_POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		$slugs = self::parse_slugs( $category );
		if ( $slugs ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Small content type, filtering by category is the point.
				array(
					'taxonomy' => FFSPOT_TAXONOMY,
					'field'    => 'slug',
					'terms'    => $slugs,
				),
			);
		}

		$query = new WP_Query( $args );
		return $query->posts;
	}

	/**
	 * Items for a view.
	 *
	 * @param string $view     'current' or 'archive'.
	 * @param string $category Comma separated slugs or ''.
	 * @param int    $limit    Maximum number, 0 for all.
	 * @return WP_Post[]
	 */
	public static function get_items( $view, $category = '', $limit = 0 ) {
		$wanted = ( self::ARCHIVE === $view ) ? self::ARCHIVE : self::CURRENT;
		$today  = self::today();
		$items  = array();

		foreach ( self::all_published( $category ) as $post ) {
			if ( self::status_of_post( $post->ID, $today ) === $wanted ) {
				$items[] = $post;
				if ( $limit > 0 && count( $items ) >= $limit ) {
					break;
				}
			}
		}
		return $items;
	}

	/**
	 * Whether a view has at least one item.
	 *
	 * @param string $view     View.
	 * @param string $category Category slugs.
	 * @return bool
	 */
	public static function has_items( $view, $category = '' ) {
		return count( self::get_items( $view, $category, 1 ) ) > 0;
	}

	/**
	 * Start and end dates of all published entries. Used by the daily check.
	 *
	 * @return array Array of array( 'from' => string, 'until' => string ).
	 */
	public static function boundary_dates() {
		$dates = array();
		foreach ( self::all_published() as $post ) {
			$fields = FFSPOT_Post_Type::get_fields( $post->ID );
			if ( ! $fields['current'] ) {
				continue;
			}
			if ( '' !== $fields['from'] || '' !== $fields['until'] ) {
				$dates[] = array(
					'from'  => $fields['from'],
					'until' => $fields['until'],
				);
			}
		}
		return $dates;
	}

	/**
	 * Splits "a, b" into clean slugs.
	 *
	 * @param string $category Raw list.
	 * @return string[]
	 */
	public static function parse_slugs( $category ) {
		$slugs = array();
		foreach ( explode( ',', (string) $category ) as $slug ) {
			$slug = sanitize_title( trim( $slug ) );
			if ( '' !== $slug ) {
				$slugs[] = $slug;
			}
		}
		return $slugs;
	}
}
