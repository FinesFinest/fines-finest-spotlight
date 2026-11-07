<?php
/**
 * Settings: defaults, access, sanitizing and the settings page.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings handling.
 */
class FFSPOT_Settings {

	const OPTION = 'ffspot_settings';
	const GROUP  = 'ffspot_settings_group';
	const PAGE   = 'ffspot-settings';

	/**
	 * Cached option values.
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Default values. Empty text values mean "use the translated default".
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'design'              => 'plugin',
			'accent'              => '#1d4ed8',
			'radius'              => 12,
			'class_section'       => '',
			'class_card'          => '',
			'class_button'        => '',
			'button_text'         => '',
			'details_text'        => '',
			'title_current'       => '',
			'intro_current'       => '',
			'title_archive'       => '',
			'intro_archive'       => '',
			'archive_text'        => '',
			'limit_current'       => 6,
			'limit_archive'       => 24,
			'partner_default'     => 1,
			'partner_label'       => '',
			'new_tab'             => 1,
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Translated defaults for text fields that are empty in the option.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function text_default( $key ) {
		switch ( $key ) {
			case 'button_text':
				return __( 'Learn more', 'fines-finest-spotlight' );
			case 'details_text':
				return __( 'Details', 'fines-finest-spotlight' );
			case 'title_current':
				return __( 'In the spotlight', 'fines-finest-spotlight' );
			case 'title_archive':
				return __( 'Earlier spotlights', 'fines-finest-spotlight' );
			case 'archive_text':
				return __( 'See earlier spotlights', 'fines-finest-spotlight' );
		}
		return '';
	}

	/**
	 * All stored values merged with the defaults (raw, no text fallback).
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$values ) {
			$stored       = get_option( self::OPTION, array() );
			self::$values = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );
		}
		return self::$values;
	}

	/**
	 * One setting. Empty text settings fall back to the translated default.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all   = self::all();
		$value = isset( $all[ $key ] ) ? $all[ $key ] : null;
		if ( is_string( $value ) && '' === trim( $value ) ) {
			$fallback = self::text_default( $key );
			if ( '' !== $fallback ) {
				return $fallback;
			}
		}
		return $value;
	}

	/**
	 * Clears the cache after the option changed.
	 */
	public static function reset_cache() {
		self::$values = null;
	}

	/**
	 * Sanitizes the whole option array.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		$design          = isset( $input['design'] ) ? sanitize_key( $input['design'] ) : $defaults['design'];
		$clean['design'] = in_array( $design, array( 'plugin', 'layout', 'none' ), true ) ? $design : $defaults['design'];

		$accent          = isset( $input['accent'] ) ? sanitize_hex_color( trim( (string) $input['accent'] ) ) : '';
		$clean['accent'] = $accent ? $accent : $defaults['accent'];

		$clean['radius'] = isset( $input['radius'] ) ? min( 60, absint( $input['radius'] ) ) : $defaults['radius'];

		foreach ( array( 'class_section', 'class_card', 'class_button' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? self::sanitize_classes( $input[ $key ] ) : '';
		}

		foreach ( array( 'button_text', 'details_text', 'title_current', 'intro_current', 'title_archive', 'intro_archive', 'archive_text', 'partner_label' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
		}

		foreach ( array( 'limit_current', 'limit_archive' ) as $key ) {
			$limit         = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : 0;
			$clean[ $key ] = $limit > 0 ? min( 100, $limit ) : $defaults[ $key ];
		}

		foreach ( array( 'partner_default', 'new_tab', 'delete_on_uninstall' ) as $key ) {
			$clean[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		self::reset_cache();
		return $clean;
	}

	/**
	 * Turns a free text of CSS classes into a clean list.
	 *
	 * @param string $value Raw classes.
	 * @return string
	 */
	public static function sanitize_classes( $value ) {
		$parts = preg_split( '/\s+/', (string) $value );
		$clean = array();
		foreach ( (array) $parts as $part ) {
			$part = sanitize_html_class( $part );
			if ( '' !== $part ) {
				$clean[] = $part;
			}
		}
		return implode( ' ', array_unique( $clean ) );
	}

	/**
	 * Adds the settings page below "Spotlights".
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=' . FFSPOT_POST_TYPE,
			__( 'Spotlight settings', 'fines-finest-spotlight' ),
			__( 'Settings', 'fines-finest-spotlight' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Registers the option, sections and fields.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section( 'ffspot_design', __( 'Design', 'fines-finest-spotlight' ), array( __CLASS__, 'section_design' ), self::PAGE );
		add_settings_section( 'ffspot_texts', __( 'Default texts', 'fines-finest-spotlight' ), array( __CLASS__, 'section_texts' ), self::PAGE );
		add_settings_section( 'ffspot_links', __( 'Links', 'fines-finest-spotlight' ), '__return_null', self::PAGE );
		add_settings_section( 'ffspot_cleanup', __( 'Deleting the plugin', 'fines-finest-spotlight' ), '__return_null', self::PAGE );

		$fields = array(
			array( 'design', __( 'Styling', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'accent', __( 'Accent color', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'radius', __( 'Corner radius', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'class_section', __( 'Extra classes for the section', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'class_card', __( 'Extra classes for each card', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'class_button', __( 'Extra classes for the button', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'title_current', __( 'Heading for current spotlights', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'intro_current', __( 'Intro for current spotlights', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'title_archive', __( 'Heading for earlier spotlights', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'intro_archive', __( 'Intro for earlier spotlights', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'button_text', __( 'Button text', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'details_text', __( 'Text of the details toggle', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'archive_text', __( 'Text of the link to earlier spotlights', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'limit_current', __( 'Current spotlights shown by default', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'limit_archive', __( 'Earlier spotlights shown by default', 'fines-finest-spotlight' ), 'ffspot_texts' ),
			array( 'partner_default', __( 'New entries are partner links', 'fines-finest-spotlight' ), 'ffspot_links' ),
			array( 'partner_label', __( 'Label on partner link cards', 'fines-finest-spotlight' ), 'ffspot_links' ),
			array( 'new_tab', __( 'Open links in a new tab', 'fines-finest-spotlight' ), 'ffspot_links' ),
			array( 'delete_on_uninstall', __( 'Remove all data', 'fines-finest-spotlight' ), 'ffspot_cleanup' ),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				'ffspot_' . $field[0],
				$field[1],
				array( __CLASS__, 'render_field' ),
				self::PAGE,
				$field[2],
				array(
					'key'       => $field[0],
					'label_for' => 'ffspot_' . $field[0],
				)
			);
		}
	}

	/**
	 * Intro text of the design section.
	 */
	public static function section_design() {
		echo '<p>' . esc_html__( 'Choose how much the plugin styles the output. "Layout only" keeps the grid and spacing and leaves colors and fonts to your theme. "None" loads no stylesheet at all.', 'fines-finest-spotlight' ) . '</p>';
	}

	/**
	 * Intro text of the texts section.
	 */
	public static function section_texts() {
		echo '<p>' . esc_html__( 'These texts apply when the block or shortcode does not set its own. Leave a field empty to use the built-in default.', 'fines-finest-spotlight' ) . '</p>';
	}

	/**
	 * Renders one field.
	 *
	 * @param array $args Field args with 'key'.
	 */
	public static function render_field( $args ) {
		$key    = $args['key'];
		$all    = self::all();
		$value  = isset( $all[ $key ] ) ? $all[ $key ] : '';
		$id     = 'ffspot_' . $key;
		$name   = self::OPTION . '[' . $key . ']';
		$help   = self::field_help( $key );
		$holder = self::text_default( $key );

		switch ( $key ) {
			case 'design':
				$options = array(
					'plugin' => __( 'Plugin styling (layout, colors, fonts)', 'fines-finest-spotlight' ),
					'layout' => __( 'Layout only (colors and fonts from the theme)', 'fines-finest-spotlight' ),
					'none'   => __( 'None (the theme styles everything)', 'fines-finest-spotlight' ),
				);
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $options as $option_value => $label ) {
					echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( $value, $option_value, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;

			case 'accent':
				echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;

			case 'radius':
				echo '<input type="number" min="0" max="60" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> px';
				break;

			case 'limit_current':
			case 'limit_archive':
				echo '<input type="number" min="1" max="100" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;

			case 'partner_default':
			case 'new_tab':
			case 'delete_on_uninstall':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '> ' . esc_html( self::checkbox_label( $key ) ) . '</label>';
				break;

			case 'intro_current':
			case 'intro_archive':
				echo '<textarea class="large-text" rows="2" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;

			default:
				echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $holder ) . '">';
		}

		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
	}

	/**
	 * Labels next to the checkboxes.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function checkbox_label( $key ) {
		switch ( $key ) {
			case 'partner_default':
				return __( 'Mark the "partner link" box by default for new entries', 'fines-finest-spotlight' );
			case 'new_tab':
				return __( 'Open the links of the cards in a new tab', 'fines-finest-spotlight' );
			case 'delete_on_uninstall':
				return __( 'Delete all spotlights, categories and settings when the plugin is deleted', 'fines-finest-spotlight' );
		}
		return '';
	}

	/**
	 * Help text below a field.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function field_help( $key ) {
		switch ( $key ) {
			case 'accent':
				return __( 'Used for buttons and highlights when plugin styling is on.', 'fines-finest-spotlight' );
			case 'radius':
				return __( 'Rounded corners of cards and buttons. 0 means square.', 'fines-finest-spotlight' );
			case 'class_section':
				return __( 'Optional. Your theme classes for the whole section, separated by spaces.', 'fines-finest-spotlight' );
			case 'class_card':
				return __( 'Optional. Your theme classes for every card, for example "card".', 'fines-finest-spotlight' );
			case 'class_button':
				return __( 'Optional. Your theme classes for the button, for example "btn btn-primary".', 'fines-finest-spotlight' );
			case 'details_text':
				return __( 'The toggle that opens the full text on a card.', 'fines-finest-spotlight' );
			case 'archive_text':
				return __( 'Shown below the current spotlights when the block or shortcode links to an archive page.', 'fines-finest-spotlight' );
			case 'partner_default':
				return __( 'Partner links get rel="sponsored" and the label below. You can change this per entry.', 'fines-finest-spotlight' );
			case 'partner_label':
				return __( 'For example "Ad" or "Affiliate link". Leave empty for no label.', 'fines-finest-spotlight' );
			case 'delete_on_uninstall':
				return __( 'Only applies when you delete the plugin on the Plugins page. Updates and deactivation never delete anything. Images stay in the media library either way.', 'fines-finest-spotlight' );
		}
		return '';
	}

	/**
	 * Renders the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap ffspot-settings">
			<h1><?php esc_html_e( 'Spotlight settings', 'fines-finest-spotlight' ); ?></h1>
			<?php settings_errors(); // Pages outside the Settings menu do not get this automatically. ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>

			<h2><?php esc_html_e( 'Shortcode and block', 'fines-finest-spotlight' ); ?></h2>
			<p><?php esc_html_e( 'Add the "Spotlight" block to any page, or use the shortcode. Both show the same output.', 'fines-finest-spotlight' ); ?></p>
			<p><code>[fines_finest_spotlight]</code> <?php esc_html_e( 'shows the current spotlights.', 'fines-finest-spotlight' ); ?></p>
			<p><code>[fines_finest_spotlight view="archive"]</code> <?php esc_html_e( 'shows earlier spotlights.', 'fines-finest-spotlight' ); ?></p>
			<table class="widefat striped ffspot-shortcode-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Attribute', 'fines-finest-spotlight' ); ?></th>
						<th><?php esc_html_e( 'Values', 'fines-finest-spotlight' ); ?></th>
						<th><?php esc_html_e( 'Meaning', 'fines-finest-spotlight' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>view</code></td><td><code>current</code>, <code>archive</code></td><td><?php esc_html_e( 'Current spotlights or earlier ones. Default: current.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>category</code></td><td><?php esc_html_e( 'Category slug, several separated by commas', 'fines-finest-spotlight' ); ?></td><td><?php esc_html_e( 'Only entries from these categories.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>limit</code></td><td><?php esc_html_e( 'Number', 'fines-finest-spotlight' ); ?></td><td><?php esc_html_e( 'How many entries at most. Default: the numbers above.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>title</code>, <code>intro</code></td><td><?php esc_html_e( 'Text', 'fines-finest-spotlight' ); ?></td><td><?php esc_html_e( 'Own heading and intro for this placement.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>header</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Show or hide heading and intro. Default: yes.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>archive_url</code>, <code>archive_text</code></td><td><?php esc_html_e( 'URL, text', 'fines-finest-spotlight' ); ?></td><td><?php esc_html_e( 'Link to the page with earlier spotlights. Only shown when there are earlier ones.', 'fines-finest-spotlight' ); ?></td></tr>
					<tr><td><code>anchor</code></td><td><?php esc_html_e( 'HTML ID', 'fines-finest-spotlight' ); ?></td><td><?php esc_html_e( 'ID of the section for links like #spotlight. Default: spotlight or spotlight-archive.', 'fines-finest-spotlight' ); ?></td></tr>
				</tbody>
			</table>
			<p><?php esc_html_e( 'Example:', 'fines-finest-spotlight' ); ?> <code>[fines_finest_spotlight view="current" category="offers" limit="3" archive_url="/earlier-spotlights/"]</code></p>
		</div>
		<?php
	}
}
