<?php
/**
 * Takes over entries from TL Spotlight (the predecessor built for one website).
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Migration from the post type tl_spotlight.
 */
class FFSPOT_Migration {

	const OLD_POST_TYPE   = 'tl_spotlight';
	const COUNT_TRANSIENT = 'ffspot_tl_count';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_ffspot_migrate', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Number of old entries, cached for an hour.
	 *
	 * @return int
	 */
	public static function count_old() {
		$count = get_transient( self::COUNT_TRANSIENT );
		if ( false !== $count ) {
			return (int) $count;
		}
		$query = new WP_Query(
			array(
				'post_type'      => self::OLD_POST_TYPE,
				'post_status'    => self::statuses(),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		$count = (int) $query->found_posts;
		set_transient( self::COUNT_TRANSIENT, $count, HOUR_IN_SECONDS );
		return $count;
	}

	/**
	 * Statuses that are taken over. Auto-drafts are left behind.
	 *
	 * @return string[]
	 */
	private static function statuses() {
		return array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' );
	}

	/**
	 * Shows the offer to migrate, and the result after it ran.
	 */
	public static function notice() {
		if ( ! current_user_can( 'manage_options' ) || ! FFSPOT_Admin::is_own_screen( true ) ) {
			return;
		}

		$result_key = 'ffspot_migrate_result_' . get_current_user_id();
		$result     = get_transient( $result_key );
		if ( is_array( $result ) && FFSPOT_Admin::is_document_request() ) {
			delete_transient( $result_key );
			self::result_notice( $result );
		}

		$count = self::count_old();
		if ( $count < 1 ) {
			return;
		}

		$url = wp_nonce_url( admin_url( 'admin-post.php?action=ffspot_migrate' ), 'ffspot_migrate' );
		?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'Fines Finest Spotlight:', 'fines-finest-spotlight' ); ?></strong>
				<?php
				printf(
					/* translators: %d: number of entries */
					esc_html( _n( 'There is %d entry from TL Spotlight on this website.', 'There are %d entries from TL Spotlight on this website.', $count, 'fines-finest-spotlight' ) ),
					(int) $count
				);
				?>
				<?php esc_html_e( 'You can take them over. IDs and images stay, the "current" flag, link, button text and brand (as category) are carried across. The old shortcodes stop working afterwards, you replace them with the new ones.', 'fines-finest-spotlight' ); ?>
			</p>
			<p><a href="<?php echo esc_url( $url ); ?>" class="button button-primary"><?php esc_html_e( 'Take over entries', 'fines-finest-spotlight' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Prints the result of a migration run.
	 *
	 * @param array $result Result array.
	 */
	private static function result_notice( $result ) {
		$migrated = isset( $result['migrated'] ) ? (int) $result['migrated'] : 0;
		$skipped  = isset( $result['skipped'] ) && is_array( $result['skipped'] ) ? $result['skipped'] : array();
		$type     = $skipped ? 'warning' : 'success';
		?>
		<div class="notice notice-<?php echo esc_attr( $type ); ?>">
			<p>
				<strong><?php esc_html_e( 'Fines Finest Spotlight:', 'fines-finest-spotlight' ); ?></strong>
				<?php
				printf(
					/* translators: %d: number of entries */
					esc_html( _n( '%d entry taken over.', '%d entries taken over.', $migrated, 'fines-finest-spotlight' ) ),
					(int) $migrated
				);
				?>
			</p>
			<?php if ( $skipped ) : ?>
				<p><?php esc_html_e( 'Skipped:', 'fines-finest-spotlight' ); ?></p>
				<ul>
					<?php foreach ( $skipped as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p><?php esc_html_e( 'Now replace the old shortcodes on your pages:', 'fines-finest-spotlight' ); ?></p>
			<ul>
				<li><code>[tl_spotlight ansicht="aktuell"]</code> &rarr; <code>[fines_finest_spotlight view="current"]</code></li>
				<li><code>[tl_spotlight ansicht="aktuell" rueckblick_link="..."]</code> &rarr; <code>[fines_finest_spotlight view="current" archive_url="..."]</code></li>
				<li><code>[tl_spotlight ansicht="archiv"]</code> &rarr; <code>[fines_finest_spotlight view="archive" anchor="spotlight-rueckblick"]</code></li>
			</ul>
			<p><?php esc_html_e( 'Then deactivate and delete TL Spotlight. Check the settings for styling and texts.', 'fines-finest-spotlight' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Runs the migration.
	 */
	public static function handle() {
		check_admin_referer( 'ffspot_migrate' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::OLD_POST_TYPE,
				'post_status'    => self::statuses(),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		$result = array(
			'migrated' => 0,
			'skipped'  => array(),
		);

		foreach ( $query->posts as $post_id ) {
			$post_id = (int) $post_id;
			$title   = get_the_title( $post_id );
			$changed = set_post_type( $post_id, FFSPOT_POST_TYPE );
			if ( ! $changed ) {
				/* translators: 1: post ID, 2: post title */
				$result['skipped'][] = sprintf( __( 'ID %1$d (%2$s): the post type could not be changed.', 'fines-finest-spotlight' ), $post_id, $title );
				continue;
			}

			$current = get_post_meta( $post_id, '_tl_spot_aktuell', true );
			update_post_meta( $post_id, FFSPOT_Post_Type::META_CURRENT, '1' === (string) $current ? '1' : '0' );
			update_post_meta( $post_id, FFSPOT_Post_Type::META_LINK, FFSPOT_Post_Type::sanitize_link( get_post_meta( $post_id, '_tl_spot_link', true ) ) );
			update_post_meta( $post_id, FFSPOT_Post_Type::META_BUTTON, sanitize_text_field( (string) get_post_meta( $post_id, '_tl_spot_btn', true ) ) );
			if ( '' === get_post_meta( $post_id, FFSPOT_Post_Type::META_FROM, true ) ) {
				update_post_meta( $post_id, FFSPOT_Post_Type::META_FROM, '' );
			}
			if ( '' === get_post_meta( $post_id, FFSPOT_Post_Type::META_UNTIL, true ) ) {
				update_post_meta( $post_id, FFSPOT_Post_Type::META_UNTIL, '' );
			}

			$brand = sanitize_text_field( (string) get_post_meta( $post_id, '_tl_spot_marke', true ) );
			if ( '' !== $brand ) {
				$terms = wp_set_object_terms( $post_id, $brand, FFSPOT_TAXONOMY, false );
				if ( is_wp_error( $terms ) ) {
					/* translators: 1: post ID, 2: brand name, 3: error message */
					$result['skipped'][] = sprintf( __( 'ID %1$d: category "%2$s" could not be set (%3$s). The entry itself was taken over.', 'fines-finest-spotlight' ), $post_id, $brand, $terms->get_error_message() );
				}
			}

			clean_post_cache( $post_id );
			++$result['migrated'];
		}

		delete_transient( self::COUNT_TRANSIENT );
		FFSPOT_Cache::flush();
		set_transient( 'ffspot_migrate_result_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) );
		exit;
	}
}
