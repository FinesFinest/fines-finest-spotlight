<?php
/**
 * Post type, taxonomy and meta fields.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the content type "Spotlight".
 */
class FFSPOT_Post_Type {

	const META_CURRENT = '_ffspot_current';
	const META_LINK    = '_ffspot_link';
	const META_BUTTON  = '_ffspot_button';
	const META_FROM    = '_ffspot_from';
	const META_UNTIL   = '_ffspot_until';
	const META_PARTNER = '_ffspot_partner';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers post type, taxonomy and meta.
	 */
	public static function register() {
		register_post_type(
			FFSPOT_POST_TYPE,
			array(
				'labels'              => array(
					'name'                  => _x( 'Spotlights', 'post type general name', 'fines-finest-spotlight' ),
					'singular_name'         => _x( 'Spotlight', 'post type singular name', 'fines-finest-spotlight' ),
					'menu_name'             => _x( 'Spotlights', 'admin menu', 'fines-finest-spotlight' ),
					'name_admin_bar'        => _x( 'Spotlight', 'add new on admin bar', 'fines-finest-spotlight' ),
					'add_new'               => __( 'Add new', 'fines-finest-spotlight' ),
					'add_new_item'          => __( 'Add new spotlight', 'fines-finest-spotlight' ),
					'new_item'              => __( 'New spotlight', 'fines-finest-spotlight' ),
					'edit_item'             => __( 'Edit spotlight', 'fines-finest-spotlight' ),
					'view_item'             => __( 'View spotlight', 'fines-finest-spotlight' ),
					'all_items'             => __( 'All spotlights', 'fines-finest-spotlight' ),
					'search_items'          => __( 'Search spotlights', 'fines-finest-spotlight' ),
					'not_found'             => __( 'No spotlights yet. Add your first one.', 'fines-finest-spotlight' ),
					'not_found_in_trash'    => __( 'No spotlights in the trash.', 'fines-finest-spotlight' ),
					'featured_image'        => __( 'Spotlight image', 'fines-finest-spotlight' ),
					'set_featured_image'    => __( 'Set spotlight image', 'fines-finest-spotlight' ),
					'remove_featured_image' => __( 'Remove spotlight image', 'fines-finest-spotlight' ),
					'use_featured_image'    => __( 'Use as spotlight image', 'fines-finest-spotlight' ),
					'item_published'        => __( 'Spotlight published.', 'fines-finest-spotlight' ),
					'item_updated'          => __( 'Spotlight updated.', 'fines-finest-spotlight' ),
				),
				'description'         => __( 'Entries that can be in the spotlight for a while.', 'fines-finest-spotlight' ),
				// No single pages, no archives, nothing in the sitemap. Spotlights only appear where the block or shortcode is.
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'menu_position'       => 25,
				'menu_icon'           => 'dashicons-star-filled',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		register_taxonomy(
			FFSPOT_TAXONOMY,
			FFSPOT_POST_TYPE,
			array(
				'labels'            => array(
					'name'                       => _x( 'Categories', 'taxonomy general name', 'fines-finest-spotlight' ),
					'singular_name'              => _x( 'Category', 'taxonomy singular name', 'fines-finest-spotlight' ),
					'menu_name'                  => __( 'Categories', 'fines-finest-spotlight' ),
					'all_items'                  => __( 'All categories', 'fines-finest-spotlight' ),
					'edit_item'                  => __( 'Edit category', 'fines-finest-spotlight' ),
					'view_item'                  => __( 'View category', 'fines-finest-spotlight' ),
					'update_item'                => __( 'Update category', 'fines-finest-spotlight' ),
					'add_new_item'               => __( 'Add new category', 'fines-finest-spotlight' ),
					'new_item_name'              => __( 'New category name', 'fines-finest-spotlight' ),
					'search_items'               => __( 'Search categories', 'fines-finest-spotlight' ),
					'popular_items'              => __( 'Popular categories', 'fines-finest-spotlight' ),
					'separate_items_with_commas' => __( 'Separate categories with commas', 'fines-finest-spotlight' ),
					'add_or_remove_items'        => __( 'Add or remove categories', 'fines-finest-spotlight' ),
					'choose_from_most_used'      => __( 'Choose from the most used categories', 'fines-finest-spotlight' ),
					'not_found'                  => __( 'No categories found.', 'fines-finest-spotlight' ),
					'no_terms'                   => __( 'No categories', 'fines-finest-spotlight' ),
					'items_list'                 => __( 'Categories list', 'fines-finest-spotlight' ),
					'items_list_navigation'      => __( 'Categories list navigation', 'fines-finest-spotlight' ),
					'back_to_items'              => __( 'Back to categories', 'fines-finest-spotlight' ),
				),
				'description'       => __( 'Group spotlights, for example by brand, topic or season. The block and shortcode can filter by category.', 'fines-finest-spotlight' ),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => true,
				'show_in_nav_menus' => false,
				'show_tagcloud'     => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);

		$meta = array(
			self::META_CURRENT => array( __CLASS__, 'sanitize_flag' ),
			self::META_LINK    => array( __CLASS__, 'sanitize_link' ),
			self::META_BUTTON  => 'sanitize_text_field',
			self::META_FROM    => array( __CLASS__, 'sanitize_date' ),
			self::META_UNTIL   => array( __CLASS__, 'sanitize_date' ),
			self::META_PARTNER => array( __CLASS__, 'sanitize_tristate' ),
		);
		foreach ( $meta as $key => $callback ) {
			register_post_meta(
				FFSPOT_POST_TYPE,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => false,
					'sanitize_callback' => $callback,
					'auth_callback'     => array( __CLASS__, 'can_edit_meta' ),
				)
			);
		}
	}

	/**
	 * Meta may be edited by anyone who can edit the post.
	 *
	 * @param bool   $allowed  Whether allowed.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public static function can_edit_meta( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * '1' or '0'.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_flag( $value ) {
		return ( '1' === (string) $value || true === $value || 1 === $value ) ? '1' : '0';
	}

	/**
	 * '1', '0' or '' (use the default from the settings).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_tristate( $value ) {
		$value = (string) $value;
		return in_array( $value, array( '1', '0' ), true ) ? $value : '';
	}

	/**
	 * http(s) URL or empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_link( $value ) {
		return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
	}

	/**
	 * A real calendar date as Y-m-d, or empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_date( $value ) {
		$value = trim( (string) $value );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return '';
		}
		if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * All spotlight fields of a post in one array.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get_fields( $post_id ) {
		$partner = get_post_meta( $post_id, self::META_PARTNER, true );
		if ( '' === $partner ) {
			$partner = FFSPOT_Settings::get( 'partner_default' ) ? '1' : '0';
		}
		return array(
			'current' => '1' === get_post_meta( $post_id, self::META_CURRENT, true ),
			'link'    => (string) get_post_meta( $post_id, self::META_LINK, true ),
			'button'  => (string) get_post_meta( $post_id, self::META_BUTTON, true ),
			'from'    => self::sanitize_date( get_post_meta( $post_id, self::META_FROM, true ) ),
			'until'   => self::sanitize_date( get_post_meta( $post_id, self::META_UNTIL, true ) ),
			'partner' => '1' === $partner,
		);
	}
}
