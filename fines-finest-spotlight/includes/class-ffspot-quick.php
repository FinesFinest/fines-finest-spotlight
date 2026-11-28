<?php
/**
 * Quick form: create or change a spotlight on one plain page, without the editor.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page "Quick add" below Spotlights.
 */
class FFSPOT_Quick {

	const PAGE   = 'ffspot-quick';
	const ACTION = 'ffspot_quick_save';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ), 9 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
	}

	/**
	 * Address of the quick form, optionally for an existing entry.
	 *
	 * @param int $post_id Post ID or 0.
	 * @return string
	 */
	public static function url( $post_id = 0 ) {
		$url = admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE . '&page=' . self::PAGE );
		return $post_id ? add_query_arg( 'post', (int) $post_id, $url ) : $url;
	}

	/**
	 * Registers the page.
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=' . FFSPOT_POST_TYPE,
			__( 'Quick add', 'fines-finest-spotlight' ),
			__( 'Quick add', 'fines-finest-spotlight' ),
			'edit_posts',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Adds "Quick form" to the row actions in the list.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( FFSPOT_POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$link = '<a href="' . esc_url( self::url( $post->ID ) ) . '">' . esc_html__( 'Quick form', 'fines-finest-spotlight' ) . '</a>';
		$new  = array();
		foreach ( $actions as $key => $action ) {
			$new[ $key ] = $action;
			if ( 'edit' === $key ) {
				$new['ffspot_quick'] = $link;
			}
		}
		if ( ! isset( $new['ffspot_quick'] ) ) {
			$new['ffspot_quick'] = $link;
		}
		return $new;
	}

	/**
	 * Media library and the small script of the form.
	 */
	public static function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, self::PAGE ) ) {
			return;
		}
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'ffspot-quick', FFSPOT_URL . 'assets/js/quick.js', array(), FFSPOT_VERSION, true );
	}

	/**
	 * Whether the long text of an entry can be edited as plain text.
	 * Text written with blocks stays in the editor, a textarea would damage it.
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	public static function is_plain_content( $content ) {
		return false === strpos( (string) $content, '<!-- wp:' );
	}

	/**
	 * The values the form starts with: defaults, an existing entry, or what was just sent and refused.
	 *
	 * @param WP_Post|null $post Entry to change, or null.
	 * @return array
	 */
	private static function values( $post ) {
		$values = array(
			'title'    => '',
			'excerpt'  => '',
			'content'  => '',
			'image_id' => 0,
			'category' => 0,
			'current'  => true,
			'from'     => '',
			'until'    => '',
			'link'     => '',
			'button'   => '',
			'partner'  => (bool) FFSPOT_Settings::get( 'partner_default' ),
		);

		if ( $post ) {
			$fields = FFSPOT_Post_Type::get_fields( $post->ID );
			$terms  = get_the_terms( $post, FFSPOT_TAXONOMY );
			$values = array(
				'title'    => $post->post_title,
				'excerpt'  => $post->post_excerpt,
				'content'  => $post->post_content,
				'image_id' => (int) get_post_thumbnail_id( $post ),
				'category' => ( is_array( $terms ) && $terms ) ? (int) $terms[0]->term_id : 0,
				'current'  => $fields['current'],
				'from'     => $fields['from'],
				'until'    => $fields['until'],
				'link'     => $fields['link'],
				'button'   => $fields['button'],
				'partner'  => $fields['partner'],
			);
		}

		$key  = 'ffspot_quick_' . get_current_user_id();
		$sent = get_transient( $key );
		if ( is_array( $sent ) ) {
			delete_transient( $key );
			$values = array_merge( $values, array_intersect_key( $sent, $values ) );
		}
		return $values;
	}

	/**
	 * Renders the form.
	 */
	public static function render_page() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses which entry to show, rights are checked below.
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( $post_id && ( ! $post || FFSPOT_POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}
		if ( ! $post && ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$v          = self::values( $post );
		$plain      = ! $post || self::is_plain_content( $post->post_content );
		$terms      = get_terms(
			array(
				'taxonomy'   => FFSPOT_TAXONOMY,
				'hide_empty' => false,
			)
		);
		$image      = $v['image_id'] ? wp_get_attachment_image( $v['image_id'], 'medium', false, array( 'class' => 'ffspot-quick-image' ) ) : '';
		$can_upload = current_user_can( 'upload_files' );
		$published  = $post && 'publish' === $post->post_status;
		?>
		<div class="wrap ffspot-settings ffspot-quick">
			<h1><?php echo esc_html( $post ? __( 'Change spotlight', 'fines-finest-spotlight' ) : __( 'Quick add', 'fines-finest-spotlight' ) ); ?></h1>
			<p class="ffspot-lead"><?php esc_html_e( 'Everything for one spotlight on one page. Fill in what you have, only the title is required.', 'fines-finest-spotlight' ); ?></p>

			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="ffspot-quick-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="ffspot_q_post" value="<?php echo esc_attr( $post ? (string) $post->ID : '0' ); ?>">
				<?php wp_nonce_field( self::ACTION, 'ffspot_q_nonce' ); ?>

				<div class="ffspot-quick-grid">
					<div class="ffspot-quick-main">
						<section class="ffspot-panel">
							<h2><?php esc_html_e( 'What it is about', 'fines-finest-spotlight' ); ?></h2>
							<p class="ffspot-quick-field">
								<label for="ffspot_q_title"><?php esc_html_e( 'Title', 'fines-finest-spotlight' ); ?> <span class="ffspot-quick-required"><?php esc_html_e( '(required)', 'fines-finest-spotlight' ); ?></span></label>
								<input type="text" id="ffspot_q_title" name="ffspot_q_title" class="large-text" required value="<?php echo esc_attr( $v['title'] ); ?>">
							</p>
							<p class="ffspot-quick-field">
								<label for="ffspot_q_excerpt"><?php esc_html_e( 'Short text', 'fines-finest-spotlight' ); ?></label>
								<textarea id="ffspot_q_excerpt" name="ffspot_q_excerpt" class="large-text" rows="3"><?php echo esc_textarea( $v['excerpt'] ); ?></textarea>
								<span class="description"><?php esc_html_e( 'One or two sentences. Always visible on the card.', 'fines-finest-spotlight' ); ?></span>
							</p>
							<?php if ( $plain ) : ?>
								<p class="ffspot-quick-field">
									<label for="ffspot_q_content"><?php esc_html_e( 'More details', 'fines-finest-spotlight' ); ?></label>
									<textarea id="ffspot_q_content" name="ffspot_q_content" class="large-text" rows="6"><?php echo esc_textarea( $v['content'] ); ?></textarea>
									<span class="description"><?php esc_html_e( 'Optional. Visitors open this text with a click on the card. An empty line starts a new paragraph.', 'fines-finest-spotlight' ); ?></span>
								</p>
							<?php else : ?>
								<p class="ffspot-quick-note">
									<?php esc_html_e( 'The longer text of this spotlight was written in the editor with blocks. It stays as it is. Change it in the editor.', 'fines-finest-spotlight' ); ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Open the editor', 'fines-finest-spotlight' ); ?></a>
								</p>
							<?php endif; ?>
						</section>

						<section class="ffspot-panel">
							<h2><?php esc_html_e( 'Image', 'fines-finest-spotlight' ); ?></h2>
							<div class="ffspot-quick-media" data-ffspot-media data-title="<?php esc_attr_e( 'Choose the spotlight image', 'fines-finest-spotlight' ); ?>" data-button="<?php esc_attr_e( 'Use this image', 'fines-finest-spotlight' ); ?>">
								<input type="hidden" name="ffspot_q_image_id" value="<?php echo esc_attr( (string) $v['image_id'] ); ?>" data-ffspot-media-id>
								<div class="ffspot-quick-preview" data-ffspot-media-preview><?php echo wp_kses_post( $image ); ?></div>
								<?php if ( $can_upload ) : ?>
									<p class="ffspot-quick-media-buttons" data-ffspot-media-buttons hidden>
										<button type="button" class="button" data-ffspot-media-choose><?php esc_html_e( 'Choose or upload an image', 'fines-finest-spotlight' ); ?></button>
										<button type="button" class="button-link ffspot-quick-remove" data-ffspot-media-remove <?php echo esc_attr( $v['image_id'] ? '' : 'hidden' ); ?>><?php esc_html_e( 'Remove the image', 'fines-finest-spotlight' ); ?></button>
									</p>
									<p class="ffspot-quick-field">
										<label for="ffspot_q_image_url"><?php esc_html_e( 'Or get the image from a web address', 'fines-finest-spotlight' ); ?></label>
										<input type="url" id="ffspot_q_image_url" name="ffspot_q_image_url" class="large-text" value="" placeholder="https://example.com/image.jpg">
										<span class="description"><?php esc_html_e( 'Link to a .jpg, .png or .webp file. On save it is copied into your media library. Only used when no image is chosen above.', 'fines-finest-spotlight' ); ?></span>
									</p>
								<?php else : ?>
									<p class="description"><?php esc_html_e( 'Your account may not upload files. Someone with more rights can add the image.', 'fines-finest-spotlight' ); ?></p>
								<?php endif; ?>
							</div>
						</section>
					</div>

					<div class="ffspot-quick-side">
						<section class="ffspot-panel">
							<h2><?php esc_html_e( 'Visibility', 'fines-finest-spotlight' ); ?></h2>
							<p class="ffspot-quick-field">
								<label class="ffspot-quick-check"><input type="checkbox" name="ffspot_q_current" value="1" <?php checked( $v['current'] ); ?>> <strong><?php esc_html_e( 'Currently in the spotlight', 'fines-finest-spotlight' ); ?></strong></label>
								<span class="description"><?php esc_html_e( 'Checked: shown among the current spotlights. Unchecked: shown in the review of earlier spotlights.', 'fines-finest-spotlight' ); ?></span>
							</p>
							<div class="ffspot-box-dates">
								<p class="ffspot-quick-field">
									<label for="ffspot_q_from"><?php esc_html_e( 'From', 'fines-finest-spotlight' ); ?></label>
									<input type="date" id="ffspot_q_from" name="ffspot_q_from" value="<?php echo esc_attr( $v['from'] ); ?>">
								</p>
								<p class="ffspot-quick-field">
									<label for="ffspot_q_until"><?php esc_html_e( 'Until', 'fines-finest-spotlight' ); ?></label>
									<input type="date" id="ffspot_q_until" name="ffspot_q_until" value="<?php echo esc_attr( $v['until'] ); ?>">
								</p>
							</div>
							<p class="description"><?php esc_html_e( 'Optional. With dates the entry goes live on the start date and moves to the review the day after the end date. Dates follow the timezone of your website.', 'fines-finest-spotlight' ); ?></p>
							<?php if ( is_array( $terms ) && $terms ) : ?>
								<p class="ffspot-quick-field">
									<label for="ffspot_q_category"><?php esc_html_e( 'Category', 'fines-finest-spotlight' ); ?></label>
									<select id="ffspot_q_category" name="ffspot_q_category">
										<option value="0"><?php esc_html_e( 'No category', 'fines-finest-spotlight' ); ?></option>
										<?php foreach ( $terms as $term ) : ?>
											<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( $v['category'], $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
							<?php endif; ?>
						</section>

						<section class="ffspot-panel">
							<h2><?php esc_html_e( 'Button', 'fines-finest-spotlight' ); ?></h2>
							<p class="ffspot-quick-field">
								<label for="ffspot_q_link"><?php esc_html_e( 'Link', 'fines-finest-spotlight' ); ?></label>
								<input type="url" id="ffspot_q_link" name="ffspot_q_link" class="large-text" value="<?php echo esc_attr( $v['link'] ); ?>" placeholder="https://">
								<span class="description"><?php esc_html_e( 'Where the button leads: a shop, an offer, a booking page or a post.', 'fines-finest-spotlight' ); ?></span>
							</p>
							<p class="ffspot-quick-field">
								<label for="ffspot_q_button"><?php esc_html_e( 'Button text', 'fines-finest-spotlight' ); ?></label>
								<input type="text" id="ffspot_q_button" name="ffspot_q_button" class="large-text" value="<?php echo esc_attr( $v['button'] ); ?>" placeholder="<?php echo esc_attr( FFSPOT_Settings::get( 'button_text' ) ); ?>">
							</p>
							<p class="ffspot-quick-field">
								<label class="ffspot-quick-check"><input type="checkbox" name="ffspot_q_partner" value="1" <?php checked( $v['partner'] ); ?>> <?php esc_html_e( 'Partner link (advertising)', 'fines-finest-spotlight' ); ?></label>
								<span class="description"><?php esc_html_e( 'Adds rel="sponsored" to the link and shows the label from the settings. Leave it unchecked for links to your own pages.', 'fines-finest-spotlight' ); ?></span>
							</p>
						</section>
					</div>
				</div>

				<div class="ffspot-quick-actions">
					<button type="submit" name="ffspot_q_status" value="publish" class="button button-primary button-large"><?php echo esc_html( $published ? __( 'Save', 'fines-finest-spotlight' ) : __( 'Publish', 'fines-finest-spotlight' ) ); ?></button>
					<button type="submit" name="ffspot_q_status" value="draft" class="button button-large"><?php echo esc_html( $published ? __( 'Take offline (draft)', 'fines-finest-spotlight' ) : __( 'Save as draft', 'fines-finest-spotlight' ) ); ?></button>
					<a class="ffspot-quick-cancel" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) ); ?>"><?php esc_html_e( 'Cancel', 'fines-finest-spotlight' ); ?></a>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Saves the form.
	 */
	public static function save() {
		check_admin_referer( self::ACTION, 'ffspot_q_nonce' );

		$post_id = isset( $_POST['ffspot_q_post'] ) ? absint( $_POST['ffspot_q_post'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( $post_id ) {
			if ( ! $post || FFSPOT_POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
			}
		} elseif ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fines-finest-spotlight' ) );
		}

		$sent = array(
			'title'    => isset( $_POST['ffspot_q_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ffspot_q_title'] ) ) : '',
			'excerpt'  => isset( $_POST['ffspot_q_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ffspot_q_excerpt'] ) ) : '',
			'content'  => isset( $_POST['ffspot_q_content'] ) ? wp_kses_post( wp_unslash( $_POST['ffspot_q_content'] ) ) : null,
			'image_id' => isset( $_POST['ffspot_q_image_id'] ) ? absint( $_POST['ffspot_q_image_id'] ) : 0,
			'category' => isset( $_POST['ffspot_q_category'] ) ? absint( $_POST['ffspot_q_category'] ) : 0,
			'current'  => ! empty( $_POST['ffspot_q_current'] ),
			'from'     => isset( $_POST['ffspot_q_from'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_q_from'] ) ) ) : '',
			'until'    => isset( $_POST['ffspot_q_until'] ) ? FFSPOT_Post_Type::sanitize_date( sanitize_text_field( wp_unslash( $_POST['ffspot_q_until'] ) ) ) : '',
			'link'     => isset( $_POST['ffspot_q_link'] ) ? FFSPOT_Post_Type::sanitize_link( esc_url_raw( wp_unslash( $_POST['ffspot_q_link'] ) ) ) : '',
			'button'   => isset( $_POST['ffspot_q_button'] ) ? sanitize_text_field( wp_unslash( $_POST['ffspot_q_button'] ) ) : '',
			'partner'  => ! empty( $_POST['ffspot_q_partner'] ),
		);
		$image_url = isset( $_POST['ffspot_q_image_url'] ) ? FFSPOT_Post_Type::sanitize_link( esc_url_raw( wp_unslash( $_POST['ffspot_q_image_url'] ) ) ) : '';
		$status    = ( isset( $_POST['ffspot_q_status'] ) && 'draft' === sanitize_key( wp_unslash( $_POST['ffspot_q_status'] ) ) ) ? 'draft' : 'publish';

		if ( '' === $sent['title'] ) {
			// Give the form back with everything that was typed.
			set_transient( 'ffspot_quick_' . get_current_user_id(), $sent, 5 * MINUTE_IN_SECONDS );
			FFSPOT_Admin::add_notice( 'error', __( 'Nothing was saved: the spotlight needs a title.', 'fines-finest-spotlight' ) );
			wp_safe_redirect( self::url( $post_id ) );
			exit;
		}

		$pending = false;
		if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
			$status  = ( $post && 'publish' === $post->post_status ) ? 'publish' : 'pending';
			$pending = 'pending' === $status;
		}

		$data = array(
			'post_type'    => FFSPOT_POST_TYPE,
			'post_title'   => $sent['title'],
			'post_excerpt' => $sent['excerpt'],
			'post_status'  => $status,
		);
		// The long text is only touched when the form showed it (plain text, no blocks).
		if ( null !== $sent['content'] && ( ! $post || self::is_plain_content( $post->post_content ) ) ) {
			$data['post_content'] = $sent['content'];
		}

		if ( $post ) {
			$data['ID'] = $post_id;
			$result     = wp_update_post( wp_slash( $data ), true );
		} else {
			$result = wp_insert_post( wp_slash( $data ), true );
		}
		if ( is_wp_error( $result ) || ! $result ) {
			set_transient( 'ffspot_quick_' . get_current_user_id(), $sent, 5 * MINUTE_IN_SECONDS );
			/* translators: %s: error message from WordPress */
			FFSPOT_Admin::add_notice( 'error', sprintf( __( 'The spotlight could not be saved: %s', 'fines-finest-spotlight' ), is_wp_error( $result ) ? $result->get_error_message() : '' ) );
			wp_safe_redirect( self::url( $post_id ) );
			exit;
		}
		$post_id = (int) $result;

		update_post_meta( $post_id, FFSPOT_Post_Type::META_CURRENT, $sent['current'] ? '1' : '0' );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_PARTNER, $sent['partner'] ? '1' : '0' );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_LINK, $sent['link'] );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_BUTTON, $sent['button'] );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_FROM, $sent['from'] );
		update_post_meta( $post_id, FFSPOT_Post_Type::META_UNTIL, $sent['until'] );

		if ( isset( $_POST['ffspot_q_category'] ) ) {
			$term = $sent['category'] ? get_term( $sent['category'], FFSPOT_TAXONOMY ) : null;
			wp_set_object_terms( $post_id, ( $term && ! is_wp_error( $term ) ) ? array( (int) $term->term_id ) : array(), FFSPOT_TAXONOMY );
		}

		if ( $sent['image_id'] && wp_attachment_is_image( $sent['image_id'] ) ) {
			set_post_thumbnail( $post_id, $sent['image_id'] );
		} elseif ( isset( $_POST['ffspot_q_image_id'] ) && ! $sent['image_id'] && current_user_can( 'upload_files' ) ) {
			delete_post_thumbnail( $post_id );
		}
		if ( '' !== $image_url && ! has_post_thumbnail( $post_id ) ) {
			FFSPOT_Admin::sideload_image( $post_id, $image_url );
		}

		FFSPOT_Cache::flush();

		$state = FFSPOT_Query::status( $sent['current'], $sent['from'], $sent['until'], FFSPOT_Query::today() );
		$title = $sent['title'];
		if ( $pending ) {
			/* translators: %s: title of the spotlight */
			FFSPOT_Admin::add_notice( 'info', sprintf( __( '"%s" is saved and waits for review. Your account may not publish.', 'fines-finest-spotlight' ), $title ) );
		} elseif ( 'draft' === $status ) {
			/* translators: %s: title of the spotlight */
			FFSPOT_Admin::add_notice( 'success', sprintf( __( '"%s" is saved as a draft. It is not on your website yet.', 'fines-finest-spotlight' ), $title ) );
		} elseif ( FFSPOT_Query::CURRENT === $state ) {
			/* translators: %s: title of the spotlight */
			FFSPOT_Admin::add_notice( 'success', sprintf( __( '"%s" is saved and in the spotlight.', 'fines-finest-spotlight' ), $title ) );
		} elseif ( FFSPOT_Query::SCHEDULED === $state ) {
			/* translators: 1: title of the spotlight, 2: date */
			FFSPOT_Admin::add_notice( 'success', sprintf( __( '"%1$s" is saved. It shows up from %2$s.', 'fines-finest-spotlight' ), $title, FFSPOT_Admin::format_date( $sent['from'] ) ) );
		} elseif ( $sent['current'] && '' !== $sent['until'] ) {
			/* translators: 1: title of the spotlight, 2: date */
			FFSPOT_Admin::add_notice( 'warning', sprintf( __( '"%1$s" is marked as current, but its end date %2$s has passed. It stays in the review until you change the date.', 'fines-finest-spotlight' ), $title, FFSPOT_Admin::format_date( $sent['until'] ) ) );
		} else {
			/* translators: %s: title of the spotlight */
			FFSPOT_Admin::add_notice( 'success', sprintf( __( '"%s" is saved and in the review of earlier spotlights.', 'fines-finest-spotlight' ), $title ) );
		}
		if ( '' !== $sent['from'] && '' !== $sent['until'] && $sent['until'] < $sent['from'] ) {
			FFSPOT_Admin::add_notice( 'warning', __( 'The end date is before the start date. The entry is saved, but it will never be current this way.', 'fines-finest-spotlight' ) );
		}

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . FFSPOT_POST_TYPE ) );
		exit;
	}
}
