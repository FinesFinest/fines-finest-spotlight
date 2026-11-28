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
			'max_width'           => 0,
			'side_padding'        => 0,
			'button_theme'        => 0,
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

		$clean['max_width']    = isset( $input['max_width'] ) ? min( 2400, absint( $input['max_width'] ) ) : 0;
		$clean['side_padding'] = isset( $input['side_padding'] ) ? min( 200, absint( $input['side_padding'] ) ) : 0;

		foreach ( array( 'partner_default', 'new_tab', 'delete_on_uninstall', 'button_theme' ) as $key ) {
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

		// The page renders the sections itself (tabs), so they need no callbacks here.
		foreach ( array_keys( self::tabs() ) as $section ) {
			add_settings_section( 'ffspot_' . $section, '', '__return_null', self::PAGE );
		}

		$fields = array(
			array( 'design', __( 'Styling', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'accent', __( 'Accent color', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'radius', __( 'Corner radius', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'max_width', __( 'Maximum width', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'side_padding', __( 'Space left and right', 'fines-finest-spotlight' ), 'ffspot_design' ),
			array( 'button_theme', __( 'Button from the theme', 'fines-finest-spotlight' ), 'ffspot_design' ),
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
			array( 'delete_on_uninstall', __( 'Remove all data', 'fines-finest-spotlight' ), 'ffspot_data' ),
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
	 * The tabs of the settings page: key => array( label, intro ).
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'design' => array(
				__( 'Design', 'fines-finest-spotlight' ),
				__( 'Choose how much the plugin styles the output. "Layout only" keeps the grid and spacing and leaves colors and fonts to your theme. "None" loads no stylesheet at all.', 'fines-finest-spotlight' ),
			),
			'texts'  => array(
				__( 'Default texts', 'fines-finest-spotlight' ),
				__( 'These texts apply when the block or shortcode does not set its own. Leave a field empty to use the built-in default.', 'fines-finest-spotlight' ),
			),
			'links'  => array(
				__( 'Links', 'fines-finest-spotlight' ),
				__( 'How the buttons on the cards behave.', 'fines-finest-spotlight' ),
			),
			'data'   => array(
				__( 'Deleting the plugin', 'fines-finest-spotlight' ),
				__( 'What happens to your spotlights when you remove the plugin.', 'fines-finest-spotlight' ),
			),
		);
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
					'plugin' => array( __( 'Plugin styling', 'fines-finest-spotlight' ), __( 'Layout, colors and fonts come from the plugin. Works out of the box.', 'fines-finest-spotlight' ) ),
					'layout' => array( __( 'Layout only', 'fines-finest-spotlight' ), __( 'Grid and spacing from the plugin, colors and fonts from your theme.', 'fines-finest-spotlight' ) ),
					'none'   => array( __( 'None', 'fines-finest-spotlight' ), __( 'No stylesheet at all. Your theme styles everything.', 'fines-finest-spotlight' ) ),
				);
				echo '<fieldset class="ffspot-choices"><legend class="screen-reader-text">' . esc_html__( 'Styling', 'fines-finest-spotlight' ) . '</legend>';
				foreach ( $options as $option_value => $option ) {
					echo '<label class="ffspot-choice"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $option_value ) . '" ' . checked( $value, $option_value, false ) . '>';
					echo '<span class="ffspot-choice-art ffspot-choice-art--' . esc_attr( $option_value ) . '" aria-hidden="true"><span></span><span></span><span></span></span>';
					echo '<span class="ffspot-choice-title">' . esc_html( $option[0] ) . '</span>';
					echo '<span class="ffspot-choice-text">' . esc_html( $option[1] ) . '</span></label>';
				}
				echo '</fieldset>';
				break;

			case 'accent':
				echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;

			case 'radius':
				echo '<input type="number" min="0" max="60" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> px';
				break;

			case 'max_width':
			case 'side_padding':
				echo '<input type="number" min="0" max="' . esc_attr( 'max_width' === $key ? '2400' : '200' ) . '" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> px';
				break;

			case 'limit_current':
			case 'limit_archive':
				echo '<input type="number" min="1" max="100" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;

			case 'partner_default':
			case 'new_tab':
			case 'delete_on_uninstall':
			case 'button_theme':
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
			case 'button_theme':
				return __( 'Let the theme style the buttons', 'fines-finest-spotlight' );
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
			case 'max_width':
				return __( 'How wide the content gets at most. 0 means as wide as the place it sits in. Many themes use 1100 to 1200.', 'fines-finest-spotlight' );
			case 'side_padding':
				return __( 'Keeps the content away from the screen edge, useful in full-width sections. 0 means no extra space.', 'fines-finest-spotlight' );
			case 'button_theme':
				return __( 'The plugin then leaves color, border and padding of the buttons alone and adds the standard WordPress button class. Use this when the buttons should look like the others on your website.', 'fines-finest-spotlight' );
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
	 * Renders the settings page: a header, tabs and one card per tab.
	 * Without JavaScript all cards are simply shown one below the other.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		?>
		<div class="wrap ffspot-settings">
			<h1><?php esc_html_e( 'Spotlight settings', 'fines-finest-spotlight' ); ?></h1>
			<p class="ffspot-lead"><?php esc_html_e( 'Set the look and the texts once. Every spotlight on your website follows them.', 'fines-finest-spotlight' ); ?></p>
			<?php settings_errors(); // Pages outside the Settings menu do not get this automatically. ?>

			<nav class="nav-tab-wrapper ffspot-tabs" aria-label="<?php esc_attr_e( 'Sections of the settings', 'fines-finest-spotlight' ); ?>">
				<?php foreach ( $tabs as $key => $tab ) : ?>
					<a class="nav-tab" href="#ffspot-tab-<?php echo esc_attr( $key ); ?>" data-ffspot-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $tab[0] ); ?></a>
				<?php endforeach; ?>
				<a class="nav-tab" href="#ffspot-tab-builder" data-ffspot-tab="builder"><?php esc_html_e( 'Shortcode builder', 'fines-finest-spotlight' ); ?></a>
			</nav>

			<form action="options.php" method="post" class="ffspot-form">
				<?php settings_fields( self::GROUP ); ?>
				<?php foreach ( $tabs as $key => $tab ) : ?>
					<section class="ffspot-panel" id="ffspot-tab-<?php echo esc_attr( $key ); ?>" data-ffspot-panel="<?php echo esc_attr( $key ); ?>">
						<h2><?php echo esc_html( $tab[0] ); ?></h2>
						<p class="ffspot-panel-intro"><?php echo esc_html( $tab[1] ); ?></p>
						<table class="form-table" role="presentation">
							<?php do_settings_fields( self::PAGE, 'ffspot_' . $key ); ?>
						</table>
					</section>
				<?php endforeach; ?>
				<div class="ffspot-save" data-ffspot-save>
					<?php submit_button( null, 'primary', 'submit', false ); ?>
				</div>
			</form>

			<section class="ffspot-panel" id="ffspot-tab-builder" data-ffspot-panel="builder">
				<h2><?php esc_html_e( 'Shortcode builder', 'fines-finest-spotlight' ); ?></h2>
				<p class="ffspot-panel-intro"><?php esc_html_e( 'In the block editor you simply add the "Spotlight" block. For page builders and the classic editor, put the shortcode together here and paste it into your page.', 'fines-finest-spotlight' ); ?></p>
				<?php self::render_builder(); ?>
			</section>
		</div>
		<?php
	}

	/**
	 * The shortcode builder. Nothing is saved, the script only assembles the text.
	 */
	private static function render_builder() {
		$terms = get_terms(
			array(
				'taxonomy'   => FFSPOT_TAXONOMY,
				'hide_empty' => false,
			)
		);
		?>
		<div class="ffspot-builder" data-ffspot-builder>
			<div class="ffspot-builder-fields">
				<p>
					<label for="ffspot_b_view"><?php esc_html_e( 'What to show', 'fines-finest-spotlight' ); ?></label>
					<select id="ffspot_b_view" data-ffspot-att="view" data-ffspot-default="current">
						<option value="current"><?php esc_html_e( 'Current spotlights', 'fines-finest-spotlight' ); ?></option>
						<option value="archive"><?php esc_html_e( 'Earlier spotlights', 'fines-finest-spotlight' ); ?></option>
					</select>
				</p>
				<p>
					<label for="ffspot_b_category"><?php esc_html_e( 'Category', 'fines-finest-spotlight' ); ?></label>
					<select id="ffspot_b_category" data-ffspot-att="category" data-ffspot-default="">
						<option value=""><?php esc_html_e( 'All categories', 'fines-finest-spotlight' ); ?></option>
						<?php if ( is_array( $terms ) ) : ?>
							<?php foreach ( $terms as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</p>
				<p>
					<label for="ffspot_b_limit"><?php esc_html_e( 'How many at most', 'fines-finest-spotlight' ); ?></label>
					<input type="number" min="1" max="100" step="1" class="small-text" id="ffspot_b_limit" data-ffspot-att="limit" data-ffspot-default="">
					<span class="description"><?php esc_html_e( 'Empty: the number from the settings.', 'fines-finest-spotlight' ); ?></span>
				</p>
				<p>
					<label for="ffspot_b_title"><?php esc_html_e( 'Own heading', 'fines-finest-spotlight' ); ?></label>
					<input type="text" class="regular-text" id="ffspot_b_title" data-ffspot-att="title" data-ffspot-default="">
				</p>
				<p>
					<label for="ffspot_b_intro"><?php esc_html_e( 'Own intro', 'fines-finest-spotlight' ); ?></label>
					<input type="text" class="regular-text" id="ffspot_b_intro" data-ffspot-att="intro" data-ffspot-default="">
				</p>
				<p>
					<label><input type="checkbox" id="ffspot_b_header" data-ffspot-att="header" data-ffspot-default="yes" data-ffspot-on="yes" data-ffspot-off="no" checked> <?php esc_html_e( 'Show heading and intro', 'fines-finest-spotlight' ); ?></label>
				</p>
				<p data-ffspot-only="current">
					<label for="ffspot_b_archive_url"><?php esc_html_e( 'Link to the page with earlier spotlights', 'fines-finest-spotlight' ); ?></label>
					<input type="text" class="regular-text" id="ffspot_b_archive_url" data-ffspot-att="archive_url" data-ffspot-default="" placeholder="/earlier-spotlights/">
					<span class="description"><?php esc_html_e( 'Only shown when there are earlier spotlights.', 'fines-finest-spotlight' ); ?></span>
				</p>
				<p>
					<label for="ffspot_b_anchor"><?php esc_html_e( 'ID of the section', 'fines-finest-spotlight' ); ?></label>
					<input type="text" class="regular-text" id="ffspot_b_anchor" data-ffspot-att="anchor" data-ffspot-default="" placeholder="spotlight">
					<span class="description"><?php esc_html_e( 'For links like #spotlight. Empty: spotlight or spotlight-archive.', 'fines-finest-spotlight' ); ?></span>
				</p>
			</div>
			<div class="ffspot-builder-result">
				<p class="ffspot-builder-label"><?php esc_html_e( 'Your shortcode', 'fines-finest-spotlight' ); ?></p>
				<code class="ffspot-builder-output" data-ffspot-output>[fines_finest_spotlight]</code>
				<p>
					<button type="button" class="button button-primary" data-ffspot-copy><?php esc_html_e( 'Copy', 'fines-finest-spotlight' ); ?></button>
					<span class="ffspot-builder-status" role="status" aria-live="polite" data-ffspot-copied="<?php esc_attr_e( 'Copied. Paste it into your page.', 'fines-finest-spotlight' ); ?>" data-ffspot-failed="<?php esc_attr_e( 'Copying did not work. Mark the text and copy it by hand.', 'fines-finest-spotlight' ); ?>"></span>
				</p>
				<noscript><p><?php esc_html_e( 'The builder needs JavaScript. Without it, use [fines_finest_spotlight] for current and [fines_finest_spotlight view="archive"] for earlier spotlights.', 'fines-finest-spotlight' ); ?></p></noscript>
			</div>
		</div>
		<?php
	}
}
