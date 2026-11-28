<?php
/**
 * Runs when the plugin is deleted on the Plugins page.
 *
 * Deletes content and settings only when the option "Remove all data" is on.
 * Images always stay in the media library.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Cleans up one site.
 */
function ffspot_uninstall_site() {
	$settings = get_option( 'ffspot_settings', array() );
	$delete   = is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] );

	wp_clear_scheduled_hook( 'ffspot_daily_check' );
	delete_option( 'ffspot_welcome' );
	delete_option( 'ffspot_last_cron_check' );
	delete_option( 'ffspot_version' );
	delete_transient( 'ffspot_tl_count' );
	delete_metadata( 'user', 0, 'ffspot_reminder_hidden', '', true );

	if ( ! $delete ) {
		return;
	}

	register_taxonomy( 'ffspot_category', 'ffspot_item', array( 'public' => false ) );

	$posts = get_posts(
		array(
			'post_type'      => 'ffspot_item',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $posts as $post_id ) {
		wp_delete_post( (int) $post_id, true );
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'ffspot_category',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term_id ) {
			wp_delete_term( (int) $term_id, 'ffspot_category' );
		}
	}

	delete_option( 'ffspot_settings' );
}

if ( is_multisite() ) {
	$ffspot_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $ffspot_sites as $ffspot_site_id ) {
		switch_to_blog( (int) $ffspot_site_id );
		ffspot_uninstall_site();
		restore_current_blog();
	}
} else {
	ffspot_uninstall_site();
}
