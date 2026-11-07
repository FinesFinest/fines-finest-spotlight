<?php
/**
 * Backend: meta box, saving, list columns, notices, welcome hint.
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

	const NONCE_ACTION = 'ffspot_save';
	const NONCE_FIELD  = 'ffspot_nonce';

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
			<p>
				<label>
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

			<?php if ( ! $is_new && 'publish' === $post->post_status ) : ?>
				<p class="ffspot-box-status"><?php echo wp_kses_post( self::status_label( $post->ID ) ); ?></p>
			<?php endif; ?>

			<hr>

			<p>
				<label for="ffspot_link"><strong><?php esc_html_e( 'Link', 'fines-finest-spotlight' ); ?></strong></label>
				<input type="url" id="ffspot_link" name="ffspot_link" value="<?php echo esc_attr( $fields['link'] ); ?>" placeholder="https://">
				<span class="description"><?php esc_html_e( 'Where the button leads: a shop, an offer, a booking page or a post.', 'fines-finest-spotlight' ); ?></span>
			</p>
			<p>
				<label for="ffspot_button"><strong><?php esc_html_e( 'Button text', 'fines-finest-spotlight' ); ?></strong></label>
				<input type="text" id="ffspot_button" name="ffspot_button" value="<?php echo esc_attr( $fields['button'] ); ?>" placeholder="<?php echo esc_attr( FFSPOT_Settings::get( 'button_text' ) ); ?>">
			</p>
			<p>
				<label>
					<input type="checkbox" name="ffspot_partner" value="1" <?php checked( $partner ); ?>>
					<?php esc_html_e( 'Partner link (advertising)', 'fines-finest-spotlight' ); ?>
				</label>
				<span class="description"><?php esc_html_e( 'Adds rel="sponsored" to the link and shows the label from the settings. Leave it unchecked for links to your own pages.', 'fines-finest-spotlight' ); ?></span>
			</p>

			<hr>

			<p>
				<label for="ffspot_order"><strong><?php esc_html_e( 'Order', 'fines-finest-spotlight' ); ?></strong></label>
				<input type="number" id="ffspot_order" name="ffspot_order" class="small-text" step="1" value="<?php echo esc_attr( (int) $post->menu_order ); ?>">
				<span class="description"><?php esc_html_e( 'Lower numbers come first. Same number: newest first.', 'fines-finest-spotlight' ); ?></span>
			</p>

			<?php if ( current_user_can( 'upload_files' ) && ! has_post_thumbnail( $post ) ) : ?>
				<hr>
				<p>
					<label for="ffspot_image_url"><strong><?php esc_html_e( 'Get the image from a web address', 'fines-finest-spotlight' ); ?></strong></label>
					<input type="url" id="ffspot_image_url" name="ffspot_image_url" value="" placeholder="https://example.com/image.jpg">
					<span class="description"><?php esc_html_e( 'Optional. Link to a .jpg, .png or .webp file. On save it is copied into your media library and set as the spotlight image. Reload the page after saving to see the result.', 'fines-finest-spotlight' ); ?></span>
				</p>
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
				$text = __( 'Current', 'fines-finest-spotlight' );
				if ( '' !== $fields['until'] ) {
					/* translators: %s: date */
					$text .= ' · ' . sprintf( __( 'until %s', 'fines-finest-spotlight' ), self::format_date( $fields['until'] ) );
				}
				return '<span class="ffspot-status ffspot-status--current"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> ' . esc_html( $text ) . '</span>';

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

		$link = isset( $_POST['ffspot_link'] ) ? FFSPOT_Post_Type::sanitize_link( wp_unslash( $_POST['ffspot_link'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_link() runs esc_url_raw.
		update_post_meta( $post_id, FFSPOT_Post_Type::META_LINK, $link );

		$button = isset( $_POST['ffspot_button'] ) ? sanitize_text_field( wp_unslash( $_POST['ffspot_button'] ) ) : '';
		update_post_meta( $post_id, FFSPOT_Post_Type::META_BUTTON, $button );

		$from  = isset( $_POST['ffspot_from'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_from'] ) ) ) : '';
		$until = isset( $_POST['ffspot_until'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_until'] ) ) ) : '';
		update_post_meta( $post_id, FFSPOT_Post_Type::META_FROM, $from );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_UNTIL, $until );

		if ( '' !== $from && '' !== $until && $until < $from ) {
			self::add_notice( 'warning', __( 'The end date is before the start date. The entry is saved, but it will never be current this way.', 'fines-finest-spotlight' ) );
		}

		$image_url = isset( $_POST['ffspot_image_url'] ) ? FFSPOT_Post_Type::sanitize_link( wp_unslash( $_POST['ffspot_image_url'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_link() runs esc_url_raw.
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
	private static function sideload_image( $post_id, $url ) {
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
					echo get_the_post_thumbnail( $post_id, array( 48, 48 ), array( 'class' => 'ffspot-thumb' ) );
				} else {
					echo '<span class="ffspot-thumb ffspot-thumb--empty" aria-hidden="true"></span>';
				}
				break;

			case 'ffspot_status':
				echo wp_kses_post( self::status_label( $post_id ) );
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
	 * Loads the admin stylesheet only on spotlight screens.
	 */
	public static function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen || FFSPOT_POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'ffspot-admin', FFSPOT_URL . 'assets/css/admin.css', array(), FFSPOT_VERSION );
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
	 * Prints queued notices and the welcome hint.
	 */
	public static function notices() {
		if ( ! self::is_document_request() ) {
			return;
		}
		$key     = 'ffspot_notices_' . get_current_user_id();
		$notices = get_transient( $key );
		if ( is_array( $notices ) && $notices ) {
			delete_transient( $key );
			foreach ( $notices as $notice ) {
				$type = in_array( $notice['type'], array( 'success', 'warning', 'error', 'info' ), true ) ? $notice['type'] : 'info';
				echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p><strong>' . esc_html__( 'Spotlight:', 'fines-finest-spotlight' ) . '</strong> ' . wp_kses_post( $notice['message'] ) . '</p></div>';
			}
		}

		self::welcome_notice();
	}

	/**
	 * First steps after activation. Shown on the Plugins page and on spotlight screens until dismissed.
	 */
	private static function welcome_notice() {
		if ( ! get_option( 'ffspot_welcome' ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( 'plugins' !== $screen->id && FFSPOT_POST_TYPE !== $screen->post_type ) {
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
						'<a href="' . esc_url( admin_url( 'post-new.php?post_type=' . FFSPOT_POST_TYPE ) ) . '">' . esc_html__( 'Spotlights → Add new', 'fines-finest-spotlight' ) . '</a>'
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
