<?php
/**
 * Backend: meta box, saving, list columns, quick toggle, reminders, notices, welcome hint.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything on the edit screen and in the list of spotlights.
 */
class FFSPOT_Admin {

	const NONCE_ACTION   = 'ffspot_save';
	const NONCE_FIELD    = 'ffspot_nonce';
	const REST_NAMESPACE = 'fines-finest-spotlight/v1';
	const REMINDER_DAYS  = 7;
	const REMINDER_META  = 'ffspot_reminder_hidden';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . FFSPOT_POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . FFSPOT_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'insert_post_data' ), 10, 2 );
		add_filter( 'manage_' . FFSPOT_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . FFSPOT_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . FFSPOT_POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_post_ffspot_dismiss_welcome', array( __CLASS__, 'dismiss_welcome' ) );
		add_action( 'admin_post_ffspot_toggle_current', array( __CLASS__, 'toggle_current' ) );
		add_action( 'admin_post_ffspot_hide_reminder', array( __CLASS__, 'hide_reminder' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_dashboard_widget' ) );
	}

	/**
	 * Whether the current admin screen belongs to this plugin (list, editor, categories, settings, quick form).
	 * The plugin prints its notices only there, plus the welcome and migration hints on the Plugins page.
	 *
	 * @param bool $or_plugins Also accept the Plugins page.
	 * @return bool
	 */
	public static function is_own_screen( $or_plugins = false ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		if ( FFSPOT_POST_TYPE === $screen->post_type ) {
			return true;
		}
		return $or_plugins && 'plugins' === $screen->id;
	}

	/**
	 * Registers the REST route the block editor uses to fetch queued notices.
	 * Hooked from the main file, because REST requests are not admin requests.
	 */
	public static function register_rest() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/notices',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_notices' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Hands the queued notices of the current user to the block editor and empties the queue.
	 *
	 * @return WP_REST_Response
	 */
	public static function rest_notices() {
		$out = array();
		foreach ( self::take_notices() as $notice ) {
			$out[] = array(
				'type'    => $notice['type'],
				'message' => wp_strip_all_tags( $notice['message'] ),
			);
		}
		return rest_ensure_response( array( 'notices' => $out ) );
	}

	/**
	 * Returns the queued notices of the current user and clears them.
	 *
	 * @return array
	 */
	private static function take_notices() {
		$key     = 'ffspot_notices_' . get_current_user_id();
		$notices = get_transient( $key );
		if ( ! is_array( $notices ) || ! $notices ) {
			return array();
		}
		delete_transient( $key );
		$clean = array();
		foreach ( $notices as $notice ) {
			if ( ! is_array( $notice ) || ! isset( $notice['message'] ) ) {
				continue;
			}
			$clean[] = array(
				'type'    => ( isset( $notice['type'] ) && in_array( $notice['type'], array( 'success', 'warning', 'error', 'info' ), true ) ) ? $notice['type'] : 'info',
				'message' => (string) $notice['message'],
			);
		}
		return $clean;
	}

	/**
	 * Registers the meta box.
	 */
	public static function add_meta_box() {
		add_meta_box(
			'ffspot_box',
			__( 'Spotlight settings', 'fines-finest-spotlight' ),
			array( __CLASS__, 'render_meta_box' ),
			FFSPOT_POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Renders the meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$fields  = FFSPOT_Post_Type::get_fields( $post->ID );
		$is_new  = 'auto-draft' === $post->post_status;
		$current = $is_new ? true : $fields['current'];
		$partner = $is_new ? (bool) FFSPOT_Settings::get( 'partner_default' ) : $fields['partner'];
		?>
		<div class="ffspot-box">
			<?php if ( ! $is_new && 'publish' === $post->post_status ) : ?>
				<p class="ffspot-box-status"><?php echo wp_kses_post( self::status_label( $post->ID ) ); ?></p>
			<?php endif; ?>

			<div class="ffspot-box-group">
				<h3 class="ffspot-box-heading"><?php esc_html_e( 'Visibility', 'fines-finest-spotlight' ); ?></h3>
				<p>
					<label class="ffspot-box-check">
						<input type="checkbox" name="ffspot_current" value="1" <?php checked( $current ); ?>>
						<strong><?php esc_html_e( 'Currently in the spotlight', 'fines-finest-spotlight' ); ?></strong>
					</label>
					<span class="description"><?php esc_html_e( 'Checked: shown among the current spotlights. Unchecked: shown in the review of earlier spotlights.', 'fines-finest-spotlight' ); ?></span>
				</p>

				<div class="ffspot-box-dates">
					<p>
						<label for="ffspot_from"><?php esc_html_e( 'From', 'fines-finest-spotlight' ); ?></label>
						<input type="date" id="ffspot_from" name="ffspot_from" value="<?php echo esc_attr( $fields['from'] ); ?>">
					</p>
					<p>
						<label for="ffspot_until"><?php esc_html_e( 'Until', 'fines-finest-spotlight' ); ?></label>
						<input type="date" id="ffspot_until" name="ffspot_until" value="<?php echo esc_attr( $fields['until'] ); ?>">
					</p>
				</div>
				<p class="description"><?php esc_html_e( 'Optional. With dates the entry goes live on the start date and moves to the review the day after the end date. Dates follow the timezone of your website.', 'fines-finest-spotlight' ); ?></p>
			</div>

			<div class="ffspot-box-group">
				<h3 class="ffspot-box-heading"><?php esc_html_e( 'Button', 'fines-finest-spotlight' ); ?></h3>
				<p>
					<label for="ffspot_link"><?php esc_html_e( 'Link', 'fines-finest-spotlight' ); ?></label>
					<input type="url" id="ffspot_link" name="ffspot_link" value="<?php echo esc_attr( $fields['link'] ); ?>" placeholder="https://">
					<span class="description"><?php esc_html_e( 'Where the button leads: a shop, an offer, a booking page or a post.', 'fines-finest-spotlight' ); ?></span>
				</p>
				<p>
					<label for="ffspot_button"><?php esc_html_e( 'Button text', 'fines-finest-spotlight' ); ?></label>
					<input type="text" id="ffspot_button" name="ffspot_button" value="<?php echo esc_attr( $fields['button'] ); ?>" placeholder="<?php echo esc_attr( FFSPOT_Settings::get( 'button_text' ) ); ?>">
				</p>
				<p>
					<label class="ffspot-box-check">
						<input type="checkbox" name="ffspot_partner" value="1" <?php checked( $partner ); ?>>
						<?php esc_html_e( 'Partner link (advertising)', 'fines-finest-spotlight' ); ?>
					</label>
					<span class="description"><?php esc_html_e( 'Adds rel="sponsored" to the link and shows the label from the settings. Leave it unchecked for links to your own pages.', 'fines-finest-spotlight' ); ?></span>
				</p>
			</div>

			<div class="ffspot-box-group">
				<h3 class="ffspot-box-heading"><?php esc_html_e( 'Order', 'fines-finest-spotlight' ); ?></h3>
				<p>
					<label for="ffspot_order" class="screen-reader-text"><?php esc_html_e( 'Order', 'fines-finest-spotlight' ); ?></label>
					<input type="number" id="ffspot_order" name="ffspot_order" class="small-text" step="1" value="<?php echo esc_attr( (int) $post->menu_order ); ?>">
					<span class="description"><?php esc_html_e( 'Lower numbers come first. Same number: newest first.', 'fines-finest-spotlight' ); ?></span>
				</p>
			</div>

			<?php if ( current_user_can( 'upload_files' ) && ! has_post_thumbnail( $post ) ) : ?>
				<div class="ffspot-box-group">
					<h3 class="ffspot-box-heading"><?php esc_html_e( 'Image', 'fines-finest-spotlight' ); ?></h3>
					<p>
						<label for="ffspot_image_url"><?php esc_html_e( 'Get the image from a web address', 'fines-finest-spotlight' ); ?></label>
						<input type="url" id="ffspot_image_url" name="ffspot_image_url" value="" placeholder="https://example.com/image.jpg">
						<span class="description"><?php esc_html_e( 'Optional. Link to a .jpg, .png or .webp file. On save it is copied into your media library and set as the spotlight image. Reload the page after saving to see the result.', 'fines-finest-spotlight' ); ?></span>
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Human readable status of an entry for today.
	 *
	 * @param int $post_id Post ID.
	 * @return string HTML.
	 */
	public static function status_label( $post_id ) {
		$fields = FFSPOT_Post_Type::get_fields( $post_id );
		$status = FFSPOT_Query::status( $fields['current'], $fields['from'], $fields['until'], FFSPOT_Query::today() );

		switch ( $status ) {
			case FFSPOT_Query::CURRENT:
				$text  = __( 'Current', 'fines-finest-spotlight' );
				$class = 'ffspot-status--current';
				if ( '' !== $fields['until'] ) {
					$left = FFSPOT_Query::days_between( FFSPOT_Query::today(), $fields['until'] );
					if ( null !== $left && $left <= self::REMINDER_DAYS ) {
						$text  .= ' · ' . self::ends_text( $left );
						$class .= ' ffspot-status--ending';
					} else {
						/* translators: %s: date */
						$text .= ' · ' . sprintf( __( 'until %s', 'fines-finest-spotlight' ), self::format_date( $fields['until'] ) );
					}
				}
				return '<span class="ffspot-status ' . esc_attr( $class ) . '"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> ' . esc_html( $text ) . '</span>';

			case FFSPOT_Query::SCHEDULED:
				/* translators: %s: date */
				$text = sprintf( __( 'Scheduled, starts %s', 'fines-finest-spotlight' ), self::format_date( $fields['from'] ) );
				return '<span class="ffspot-status ffspot-status--scheduled"><span class="dashicons dashicons-clock" aria-hidden="true"></span> ' . esc_html( $text ) . '</span>';

			default:
				$text = __( 'Review', 'fines-finest-spotlight' );
				if ( $fields['current'] && '' !== $fields['until'] ) {
					/* translators: %s: date */
					$text .= ' · ' . sprintf( __( 'ended %s', 'fines-finest-spotlight' ), self::format_date( $fields['until'] ) );
				}
				return '<span class="ffspot-status ffspot-status--archive"><span class="dashicons dashicons-backup" aria-hidden="true"></span> ' . esc_html( $text ) . '</span>';
		}
	}

	/**
	 * "ends today", "ends tomorrow" or "ends in 3 days".
	 *
	 * @param int $days_left Days until the end date.
	 * @return string
	 */
	public static function ends_text( $days_left ) {
		if ( $days_left <= 0 ) {
			return __( 'ends today', 'fines-finest-spotlight' );
		}
		if ( 1 === $days_left ) {
			return __( 'ends tomorrow', 'fines-finest-spotlight' );
		}
		/* translators: %d: number of days */
		return sprintf( _n( 'ends in %d day', 'ends in %d days', $days_left, 'fines-finest-spotlight' ), $days_left );
	}

	/**
	 * Y-m-d as the site date format.
	 *
	 * @param string $date Y-m-d.
	 * @return string
	 */
	public static function format_date( $date ) {
		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $dt ) {
			return $date;
		}
		return wp_date( get_option( 'date_format' ), $dt->getTimestamp() );
	}

	/**
	 * Saves the meta box fields.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		update_post_meta( $post_id, FFSPOT_Post_Type::META_CURRENT, empty( $_POST['ffspot_current'] ) ? '0' : '1' );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_PARTNER, empty( $_POST['ffspot_partner'] ) ? '0' : '1' );

		$link = isset( $_POST['ffspot_link'] ) ? FFSPOT_Post_Type::sanitize_link( esc_url_raw( wp_unslash( $_POST['ffspot_link'] ) ) ) : '';
		update_post_meta( $post_id, FFSPOT_Post_Type::META_LINK, $link );

		$button = isset( $_POST['ffspot_button'] ) ? sanitize_text_field( wp_unslash( $_POST['ffspot_button'] ) ) : '';
		update_post_meta( $post_id, FFSPOT_Post_Type::META_BUTTON, $button );

		$from  = isset( $_POST['ffspot_from'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_from'] ) ) ) : '';
		$until = isset( $_POST['ffspot_until'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_until'] ) ) ) : '';
		update_post_meta( $post_id, FFSPOT_Post_Type::META_FROM, $from );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_UNTIL, $until );

		if ( '' !== $from && '' !== $until && $until < $from ) {
			self::add_notice( 'warning', __( 'The end date is before the start date. The entry is saved, but it will never be current this way.', 'fines-finest-spotlight' ) );
		} elseif ( ! empty( $_POST['ffspot_current'] ) && '' !== $until && $until < FFSPOT_Query::today() && 'publish' === $post->post_status ) {
			/* translators: 1: title of the spotlight, 2: date */
			self::add_notice( 'warning', sprintf( __( '"%1$s" is marked as current, but its end date %2$s has passed. It stays in the review until you change the date.', 'fines-finest-spotlight' ), get_the_title( $post_id ), self::format_date( $until ) ) );
		}

		$image_url = isset( $_POST['ffspot_image_url'] ) ? FFSPOT_Post_Type::sanitize_link( esc_url_raw( wp_unslash( $_POST['ffspot_image_url'] ) ) ) : '';
		if ( '' !== $image_url ) {
			self::sideload_image( $post_id, $image_url );
		}
	}

	/**
	 * Copies an image from a URL into the media library and sets it as the thumbnail.
	 * Success and failure both end up as a notice. Nothing fails silently.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Image URL.
	 */
	public static function sideload_image( $post_id, $url ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			self::add_notice( 'error', __( 'The image was not loaded: your account may not upload files.', 'fines-finest-spotlight' ) );
			return;
		}
		if ( has_post_thumbnail( $post_id ) ) {
			self::add_notice( 'warning', __( 'The image was not loaded: this spotlight already has an image. Remove it first.', 'fines-finest-spotlight' ) );
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$title         = get_the_title( $post_id );
		$attachment_id = media_sideload_image( $url, $post_id, $title, 'id' );

		if ( is_wp_error( $attachment_id ) ) {
			/* translators: %s: error message from WordPress */
			self::add_notice( 'error', sprintf( __( 'The image could not be loaded: %s', 'fines-finest-spotlight' ), $attachment_id->get_error_message() ) );
			return;
		}

		set_post_thumbnail( $post_id, $attachment_id );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title );
		self::add_notice( 'success', __( 'The image was added to the media library and set as the spotlight image.', 'fines-finest-spotlight' ) );
	}

	/**
	 * Writes the order field into menu_order while the post is being saved.
	 *
	 * @param array $data    Slashed post data.
	 * @param array $postarr Raw post array.
	 * @return array
	 */
	public static function insert_post_data( $data, $postarr ) {
		if ( ! isset( $data['post_type'] ) || FFSPOT_POST_TYPE !== $data['post_type'] ) {
			return $data;
		}
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return $data;
		}
		if ( ! isset( $_POST['ffspot_order'] ) ) {
			return $data;
		}
		if ( empty( $postarr['ID'] ) || ! current_user_can( 'edit_post', $postarr['ID'] ) ) {
			return $data;
		}
		$data['menu_order'] = (int) sanitize_text_field( wp_unslash( $_POST['ffspot_order'] ) );
		return $data;
	}

	/**
	 * Columns of the list table.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['ffspot_image'] = __( 'Image', 'fines-finest-spotlight' );
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['ffspot_status'] = __( 'Status', 'fines-finest-spotlight' );
				$new['ffspot_period'] = __( 'Period', 'fines-finest-spotlight' );
				$new['ffspot_order']  = __( 'Order', 'fines-finest-spotlight' );
			}
		}
		return $new;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'ffspot_image':
				if ( has_post_thumbnail( $post_id ) ) {
					echo wp_kses_post( get_the_post_thumbnail( $post_id, array( 48, 48 ), array( 'class' => 'ffspot-thumb' ) ) );
				} else {
					echo '<span class="ffspot-thumb ffspot-thumb--empty" aria-hidden="true"></span>';
				}
				break;

			case 'ffspot_status':
				if ( 'publish' !== get_post_status( $post_id ) ) {
					// Drafts and private entries are shown nowhere, whatever their dates say.
					echo '<span class="ffspot-status ffspot-status--archive"><span class="dashicons dashicons-hidden" aria-hidden="true"></span> ' . esc_html__( 'Not published', 'fines-finest-spotlight' ) . '</span>';
					break;
				}
				echo wp_kses_post( self::status_label( $post_id ) );
				self::toggle_link( $post_id );
				break;

			case 'ffspot_period':
				$fields = FFSPOT_Post_Type::get_fields( $post_id );
				if ( '' === $fields['from'] && '' === $fields['until'] ) {
					echo '&ndash;';
				} elseif ( '' !== $fields['from'] && '' !== $fields['until'] ) {
					echo esc_html( self::format_date( $fields['from'] ) . ' – ' . self::format_date( $fields['until'] ) );
				} elseif ( '' !== $fields['from'] ) {
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'from %s', 'fines-finest-spotlight' ), self::format_date( $fields['from'] ) ) );
				} else {
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'until %s', 'fines-finest-spotlight' ), self::format_date( $fields['until'] ) ) );
				}
				break;

			case 'ffspot_order':
				$post = get_post( $post_id );
				echo esc_html( $post ? (string) (int) $post->menu_order : '0' );
				break;
		}
	}

	/**
	 * Sortable columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function sortable_columns( $columns ) {
		$columns['ffspot_order'] = 'menu_order';
		return $columns;
	}

	/**
	 * The link below the status that moves an entry in or out of the spotlight.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function toggle_link( $post_id ) {
		if ( 'publish' !== get_post_status( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$fields = FFSPOT_Post_Type::get_fields( $post_id );
		$status = FFSPOT_Query::status( $fields['current'], $fields['from'], $fields['until'], FFSPOT_Query::today() );

		if ( $fields['current'] && FFSPOT_Query::ARCHIVE === $status ) {
			// The flag is set, the end date has passed. Only new dates bring it back.
			echo '<a class="ffspot-toggle" href="' . esc_url( FFSPOT_Quick::url( $post_id ) ) . '">' . esc_html__( 'Change the dates', 'fines-finest-spotlight' ) . '</a>';
			return;
		}

		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=ffspot_toggle_current&post=' . (int) $post_id ),
			'ffspot_toggle_' . (int) $post_id
		);
		$text = $fields['current'] ? __( 'Move to the review', 'fines-finest-spotlight' ) : __( 'Put in the spotlight', 'fines-finest-spotlight' );
		echo '<a class="ffspot-toggle" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/**
	 * Switches the "current" flag of one entry from the list.
	 */
	public static function toggle_current() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'ffspot_toggle_' . $post_id );

		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || FFSPOT_POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}

		$fields = FFSPOT_Post_Type::get_fields( $post_id );
		$new    = ! $fields['current'];
		update_post_meta( $post_id, FFSPOT_Post_Type::META_CURRENT, $new ? '1' : '0' );
		FFSPOT_Cache::flush();

		$title  = get_the_title( $post_id );
		$status = FFSPOT_Query::status( $new, $fields['from'], $fields['until'], FFSPOT_Query::today() );
		if ( ! $new ) {
			/* translators: %s: title of the spotlight */
			self::add_notice( 'success', sprintf( __( '"%s" is now in the review of earlier spotlights.', 'fines-finest-spotlight' ), $title ) );
		} elseif ( FFSPOT_Query::CURRENT === $status ) {
			/* translators: %s: title of the spotlight */
			self::add_notice( 'success', sprintf( __( '"%s" is now in the spotlight.', 'fines-finest-spotlight' ), $title ) );
		} elseif ( FFSPOT_Query::SCHEDULED === $status ) {
			/* translators: 1: title of the spotlight, 2: date */
			self::add_notice( 'info', sprintf( __( '"%1$s" is marked as current. It shows up from %2$s, its start date.', 'fines-finest-spotlight' ), $title, self::format_date( $fields['from'] ) ) );
		} else {
			/* translators: 1: title of the spotlight, 2: date */
			self::add_notice( 'warning', sprintf( __( '"%1$s" is marked as current, but its end date %2$s has passed. It stays in the review until you change the date.', 'fines-finest-spotlight' ), $title, self::format_date( $fields['until'] ) ) );
		}

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) );
		exit;
	}

	/**
	 * Loads the admin stylesheet on spotlight screens and where the plugin prints its own notices.
	 */
	public static function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$own = FFSPOT_POST_TYPE === $screen->post_type;
		if ( ! $own && ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'ffspot-admin', FFSPOT_URL . 'assets/css/admin.css', array(), FFSPOT_VERSION );

		if ( $own && false !== strpos( $screen->id, FFSPOT_Settings::PAGE ) ) {
			wp_enqueue_script( 'ffspot-admin', FFSPOT_URL . 'assets/js/admin.js', array(), FFSPOT_VERSION, true );
		}
	}

	/**
	 * Block editor of a spotlight: shows the plugin's notices right after saving.
	 */
	public static function enqueue_editor() {
		$screen = get_current_screen();
		if ( ! $screen || FFSPOT_POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script( 'ffspot-editor-notices', FFSPOT_URL . 'assets/js/editor-notices.js', array( 'wp-data', 'wp-api-fetch', 'wp-notices', 'wp-edit-post', 'wp-dom-ready' ), FFSPOT_VERSION, true );
		wp_add_inline_script(
			'ffspot-editor-notices',
			'window.ffspotEditor = ' . wp_json_encode(
				array(
					'path'   => '/' . self::REST_NAMESPACE . '/notices',
					'prefix' => __( 'Spotlight:', 'fines-finest-spotlight' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Whether this request renders a page a person will see.
	 *
	 * The block editor saves meta boxes with a background request that redirects to the edit screen
	 * and renders it unseen. Printing queued notices there would use them up before anyone sees them.
	 * Browsers mark real page loads with Sec-Fetch-Dest: document; without the header we assume a page load.
	 *
	 * @return bool
	 */
	public static function is_document_request() {
		if ( isset( $_REQUEST['meta-box-loader'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to print queued notices.
			return false;
		}
		if ( ! isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ) {
			return true;
		}
		return 'document' === sanitize_key( wp_unslash( $_SERVER['HTTP_SEC_FETCH_DEST'] ) );
	}

	/**
	 * Queues a notice for the current user.
	 *
	 * @param string $type    success, warning, error or info.
	 * @param string $message Message.
	 */
	public static function add_notice( $type, $message ) {
		$key     = 'ffspot_notices_' . get_current_user_id();
		$notices = get_transient( $key );
		if ( ! is_array( $notices ) ) {
			$notices = array();
		}
		$notices[] = array(
			'type'    => $type,
			'message' => $message,
		);
		set_transient( $key, $notices, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Prints queued notices, the reminder and the welcome hint.
	 */
	public static function notices() {
		if ( ! self::is_document_request() ) {
			return;
		}
		self::welcome_notice();
		if ( ! self::is_own_screen() ) {
			// Queued notices wait for the next spotlight screen. Other admin pages stay untouched.
			return;
		}
		foreach ( self::take_notices() as $notice ) {
			echo '<div class="notice notice-' . esc_attr( $notice['type'] ) . ' is-dismissible"><p><strong>' . esc_html__( 'Spotlight:', 'fines-finest-spotlight' ) . '</strong> ' . wp_kses_post( $notice['message'] ) . '</p></div>';
		}

		self::reminder_notice();
	}

	/**
	 * Reminder before a spotlight ends, in the list of spotlights only.
	 * The dashboard gets a widget instead (see dashboard_widget()), which people can hide.
	 */
	private static function reminder_notice() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( 'edit-' . FFSPOT_POST_TYPE !== $screen->id ) {
			return;
		}

		$soon = FFSPOT_Query::ending_soon( FFSPOT_Query::published_entries(), FFSPOT_Query::today(), self::REMINDER_DAYS );
		if ( ! $soon['ending'] ) {
			return;
		}
		$gap = '' !== $soon['gap_from'];

		$signature = md5( (string) wp_json_encode( $soon ) );
		if ( get_user_meta( get_current_user_id(), self::REMINDER_META, true ) === $signature ) {
			return;
		}

		$hide_url = wp_nonce_url( admin_url( 'admin-post.php?action=ffspot_hide_reminder&sig=' . $signature ), 'ffspot_hide_reminder' );
		$new_url  = FFSPOT_Quick::url();
		?>
		<div class="notice notice-<?php echo esc_attr( $gap ? 'warning' : 'info' ); ?> ffspot-reminder">
			<p class="ffspot-reminder-title">
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<strong>
					<?php
					if ( $gap ) {
						/* translators: %s: date */
						echo esc_html( sprintf( __( 'Spotlight: from %s nothing is current any more.', 'fines-finest-spotlight' ), self::format_date( $soon['gap_from'] ) ) );
					} else {
						esc_html_e( 'Spotlight: an entry ends soon.', 'fines-finest-spotlight' );
					}
					?>
				</strong>
			</p>
			<ul class="ffspot-reminder-list">
				<?php foreach ( $soon['ending'] as $row ) : ?>
					<li>
						<?php
						$edit = current_user_can( 'edit_post', $row['id'] ) ? FFSPOT_Quick::url( $row['id'] ) : '';
						if ( $edit ) {
							echo '<a href="' . esc_url( $edit ) . '">' . esc_html( get_the_title( $row['id'] ) ) . '</a>';
						} else {
							echo esc_html( get_the_title( $row['id'] ) );
						}
						/* translators: 1: "ends in 3 days", 2: date */
						echo ' ' . esc_html( sprintf( __( '%1$s (%2$s)', 'fines-finest-spotlight' ), self::ends_text( $row['days_left'] ), self::format_date( $row['until'] ) ) );
						?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p>
				<?php
				if ( $gap ) {
					esc_html_e( 'The section with the current spotlights then disappears from your website by itself. Extend the date or add a new spotlight if it should stay.', 'fines-finest-spotlight' );
				} else {
					esc_html_e( 'Other spotlights stay current, so the section stays on your website.', 'fines-finest-spotlight' );
				}
				?>
			</p>
			<p class="ffspot-reminder-actions">
				<?php if ( $gap ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Add a new spotlight', 'fines-finest-spotlight' ); ?></a>
				<?php endif; ?>
				<a class="ffspot-reminder-hide" href="<?php echo esc_url( $hide_url ); ?>"><?php esc_html_e( 'Hide this note', 'fines-finest-spotlight' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Registers the dashboard widget for people who can edit spotlights.
	 * A normal widget: it can be moved, collapsed or hidden under Screen Options.
	 */
	public static function add_dashboard_widget() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget( 'ffspot_dashboard', __( 'Spotlight', 'fines-finest-spotlight' ), array( __CLASS__, 'dashboard_widget' ) );
	}

	/**
	 * Content of the dashboard widget: what is current, what ends soon, and a warning when nothing would be left.
	 */
	public static function dashboard_widget() {
		$entries = FFSPOT_Query::published_entries();
		$today   = FFSPOT_Query::today();
		$current = 0;
		foreach ( $entries as $entry ) {
			if ( FFSPOT_Query::CURRENT === FFSPOT_Query::status( ! empty( $entry['current'] ), $entry['from'], $entry['until'], $today ) ) {
				++$current;
			}
		}
		$soon     = FFSPOT_Query::ending_soon( $entries, $today, self::REMINDER_DAYS );
		$list_url = admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE );
		?>
		<div class="ffspot-widget">
			<p class="ffspot-widget-count">
				<?php
				/* translators: %d: number of current spotlights */
				echo esc_html( sprintf( _n( '%d spotlight is current.', '%d spotlights are current.', $current, 'fines-finest-spotlight' ), $current ) );
				?>
			</p>
			<?php if ( '' !== $soon['gap_from'] ) : ?>
				<p class="ffspot-widget-warning">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<?php
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'From %s nothing is current any more. The section then disappears from your website.', 'fines-finest-spotlight' ), self::format_date( $soon['gap_from'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php if ( $soon['ending'] ) : ?>
				<ul class="ffspot-reminder-list">
					<?php foreach ( $soon['ending'] as $row ) : ?>
						<li>
							<?php
							$edit = current_user_can( 'edit_post', $row['id'] ) ? FFSPOT_Quick::url( $row['id'] ) : '';
							if ( $edit ) {
								echo '<a href="' . esc_url( $edit ) . '">' . esc_html( get_the_title( $row['id'] ) ) . '</a>';
							} else {
								echo esc_html( get_the_title( $row['id'] ) );
							}
							/* translators: 1: "ends in 3 days", 2: date */
							echo ' ' . esc_html( sprintf( __( '%1$s (%2$s)', 'fines-finest-spotlight' ), self::ends_text( $row['days_left'] ), self::format_date( $row['until'] ) ) );
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( 0 === $current ) : ?>
				<p><?php esc_html_e( 'Nothing is in the spotlight right now, so the section is hidden on your website.', 'fines-finest-spotlight' ); ?></p>
			<?php endif; ?>
			<p class="ffspot-reminder-actions">
				<a class="button button-primary" href="<?php echo esc_url( FFSPOT_Quick::url() ); ?>"><?php esc_html_e( 'Add a new spotlight', 'fines-finest-spotlight' ); ?></a>
				<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Open the spotlights', 'fines-finest-spotlight' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Hides the current reminder for this user. A new situation (other dates, other entries) shows it again.
	 */
	public static function hide_reminder() {
		check_admin_referer( 'ffspot_hide_reminder' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}
		$signature = isset( $_GET['sig'] ) ? sanitize_key( wp_unslash( $_GET['sig'] ) ) : '';
		if ( '' !== $signature ) {
			update_user_meta( get_current_user_id(), self::REMINDER_META, $signature );
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) );
		exit;
	}

	/**
	 * First steps after activation. Shown on the Plugins page and on spotlight screens until dismissed.
	 */
	private static function welcome_notice() {
		if ( ! get_option( 'ffspot_welcome' ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( ! self::is_own_screen( true ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=ffspot_dismiss_welcome' ), 'ffspot_dismiss_welcome' );
		?>
		<div class="notice notice-info ffspot-welcome">
			<p><strong><?php esc_html_e( 'Fines Finest Spotlight is ready. Three steps to your first spotlight:', 'fines-finest-spotlight' ); ?></strong></p>
			<ol>
				<li>
					<?php
					printf(
						/* translators: %s: link to "Add new spotlight" */
						esc_html__( 'Create an entry under %s. Give it a title, a short text and an image.', 'fines-finest-spotlight' ),
						'<a href="' . esc_url( FFSPOT_Quick::url() ) . '">' . esc_html__( 'Spotlights → Quick add', 'fines-finest-spotlight' ) . '</a>'
					);
					?>
				</li>
				<li><?php esc_html_e( 'Put the "Spotlight" block on a page. Without the block editor use the shortcode [fines_finest_spotlight].', 'fines-finest-spotlight' ); ?></li>
				<li>
					<?php
					printf(
						/* translators: %s: link to the settings page */
						esc_html__( 'Choose colors, texts and how much the plugin styles under %s.', 'fines-finest-spotlight' ),
						'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE . '&page=' . FFSPOT_Settings::PAGE ) ) . '">' . esc_html__( 'Spotlights → Settings', 'fines-finest-spotlight' ) . '</a>'
					);
					?>
				</li>
			</ol>
			<p><a href="<?php echo esc_url( $dismiss_url ); ?>" class="button"><?php esc_html_e( 'Got it, do not show again', 'fines-finest-spotlight' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Removes the welcome hint for good.
	 */
	public static function dismiss_welcome() {
		check_admin_referer( 'ffspot_dismiss_welcome' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}
		delete_option( 'ffspot_welcome' );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) );
		exit;
	}
}
