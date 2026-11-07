<?php
/**
 * Output: section, cards, shortcode and stylesheet loading.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the HTML. Shortcode and block both end up here.
 */
class FFSPOT_Render {

	const STYLE_HANDLE = 'ffspot-frontend';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_shortcode( 'fines_finest_spotlight', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Registers the stylesheet. It is only enqueued when a spotlight is rendered.
	 */
	public static function register_assets() {
		wp_register_style( self::STYLE_HANDLE, FFSPOT_URL . 'assets/css/frontend.css', array(), FFSPOT_VERSION );
		$inline = self::inline_css();
		if ( '' !== $inline ) {
			wp_add_inline_style( self::STYLE_HANDLE, $inline );
		}
	}

	/**
	 * Accent color and radius as CSS variables. Only with full plugin styling.
	 *
	 * @return string
	 */
	public static function inline_css() {
		if ( 'plugin' !== FFSPOT_Settings::get( 'design' ) ) {
			return '';
		}
		$accent = sanitize_hex_color( (string) FFSPOT_Settings::get( 'accent' ) );
		if ( ! $accent ) {
			$accent = '#1d4ed8';
		}
		$radius = absint( FFSPOT_Settings::get( 'radius' ) );
		$text   = self::is_light_color( $accent ) ? '#111827' : '#ffffff';
		return '.ffspot{--ffspot-accent:' . $accent . ';--ffspot-accent-text:' . $text . ';--ffspot-radius:' . $radius . 'px}';
	}

	/**
	 * Whether a hex color is light enough to need dark text on it.
	 *
	 * @param string $hex Color like #1d4ed8.
	 * @return bool
	 */
	public static function is_light_color( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return false;
		}
		$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
		$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
		$b = hexdec( substr( $hex, 4, 2 ) ) / 255;
		// Relative luminance, see WCAG 2.x.
		$lin = function ( $c ) {
			return ( $c <= 0.03928 ) ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		};
		$luminance = 0.2126 * $lin( $r ) + 0.7152 * $lin( $g ) + 0.0722 * $lin( $b );
		return $luminance > 0.45;
	}

	/**
	 * Enqueues the stylesheet unless styling is off.
	 */
	public static function enqueue_style() {
		if ( 'none' === FFSPOT_Settings::get( 'design' ) ) {
			return;
		}
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	/**
	 * Shortcode attributes and their defaults.
	 *
	 * @return array
	 */
	public static function default_atts() {
		return array(
			'view'         => 'current',
			'category'     => '',
			'limit'        => '',
			'title'        => '',
			'intro'        => '',
			'header'       => 'yes',
			'archive_url'  => '',
			'archive_text' => '',
			'anchor'       => '',
			'class'        => '',
		);
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( self::default_atts(), is_array( $atts ) ? $atts : array(), 'fines_finest_spotlight' );
		return self::render( $atts );
	}

	/**
	 * Cleans attributes and fills defaults from the settings.
	 *
	 * @param array $atts Raw attributes.
	 * @return array
	 */
	public static function normalize( $atts ) {
		$atts = wp_parse_args( (array) $atts, self::default_atts() );

		$view = sanitize_key( (string) $atts['view'] );
		if ( in_array( $view, array( 'archive', 'earlier', 'past' ), true ) ) {
			$view = FFSPOT_Query::ARCHIVE;
		} else {
			$view = FFSPOT_Query::CURRENT;
		}

		$limit = absint( $atts['limit'] );
		if ( 0 === $limit ) {
			$limit = absint( FFSPOT_Settings::get( FFSPOT_Query::ARCHIVE === $view ? 'limit_archive' : 'limit_current' ) );
		}

		$header = $atts['header'];
		if ( is_string( $header ) ) {
			$header = ! in_array( strtolower( trim( $header ) ), array( 'no', 'false', '0', 'off' ), true );
		}

		$anchor = sanitize_html_class( (string) $atts['anchor'] );
		if ( '' === $anchor ) {
			$anchor = FFSPOT_Query::ARCHIVE === $view ? 'spotlight-archive' : 'spotlight';
		}

		return array(
			'view'         => $view,
			'category'     => implode( ',', FFSPOT_Query::parse_slugs( $atts['category'] ) ),
			'limit'        => $limit,
			'title'        => sanitize_text_field( (string) $atts['title'] ),
			'intro'        => sanitize_text_field( (string) $atts['intro'] ),
			'header'       => (bool) $header,
			'archive_url'  => esc_url_raw( (string) $atts['archive_url'] ),
			'archive_text' => sanitize_text_field( (string) $atts['archive_text'] ),
			'anchor'       => $anchor,
			'class'        => FFSPOT_Settings::sanitize_classes( $atts['class'] ),
		);
	}

	/**
	 * Renders a section. Returns '' when there is nothing to show, except in the editor preview.
	 *
	 * @param array  $atts    Attributes.
	 * @param string $context 'frontend' or 'preview'.
	 * @return string
	 */
	public static function render( $atts, $context = 'frontend' ) {
		$a     = self::normalize( $atts );
		$items = FFSPOT_Query::get_items( $a['view'], $a['category'], $a['limit'] );

		if ( ! $items ) {
			return ( 'preview' === $context ) ? self::preview_notice( $a ) : '';
		}

		self::enqueue_style();

		$design     = FFSPOT_Settings::get( 'design' );
		$is_archive = FFSPOT_Query::ARCHIVE === $a['view'];
		$count      = count( $items );

		$classes = array( 'ffspot', 'ffspot--' . $a['view'], 'ffspot--n' . min( $count, 3 ) );
		if ( 'none' !== $design ) {
			$classes[] = 'ffspot--layout';
		}
		if ( 'plugin' === $design ) {
			$classes[] = 'ffspot--skin';
		}
		foreach ( array( FFSPOT_Settings::get( 'class_section' ), $a['class'] ) as $extra ) {
			if ( '' !== $extra ) {
				$classes[] = $extra;
			}
		}

		$title = '' !== $a['title'] ? $a['title'] : FFSPOT_Settings::get( $is_archive ? 'title_archive' : 'title_current' );
		$intro = '' !== $a['intro'] ? $a['intro'] : (string) FFSPOT_Settings::get( $is_archive ? 'intro_archive' : 'intro_current' );

		$html  = '<section id="' . esc_attr( $a['anchor'] ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		$html .= '<div class="ffspot-inner">';

		if ( $a['header'] && ( '' !== $title || '' !== $intro ) ) {
			$html .= '<header class="ffspot-header">';
			if ( '' !== $title ) {
				$html .= '<h2 class="ffspot-title">' . esc_html( $title ) . '</h2>';
			}
			if ( '' !== $intro ) {
				$html .= '<p class="ffspot-intro">' . esc_html( $intro ) . '</p>';
			}
			$html .= '</header>';
		}

		$html .= '<div class="ffspot-list ffspot-list--' . esc_attr( $a['view'] ) . ' ffspot-list--n' . esc_attr( (string) min( $count, 3 ) ) . '">';
		foreach ( $items as $post ) {
			$html .= self::card( $post, $a['view'] );
		}
		$html .= '</div>';

		if ( ! $is_archive && '' !== $a['archive_url'] && FFSPOT_Query::has_items( FFSPOT_Query::ARCHIVE, $a['category'] ) ) {
			$text  = '' !== $a['archive_text'] ? $a['archive_text'] : FFSPOT_Settings::get( 'archive_text' );
			$html .= '<div class="ffspot-more"><a class="' . esc_attr( self::button_classes( 'ffspot-button--secondary' ) ) . '" href="' . esc_url( $a['archive_url'] ) . '">' . esc_html( $text ) . '</a></div>';
		}

		$html .= '</div></section>';

		/**
		 * Filters the finished HTML of a spotlight section.
		 *
		 * @param string $html  Section HTML.
		 * @param array  $a     Normalized attributes.
		 * @param array  $items Posts shown.
		 */
		return apply_filters( 'ffspot_section_html', $html, $a, $items );
	}

	/**
	 * Button classes including the ones from the settings.
	 *
	 * @param string $modifier Extra modifier class.
	 * @return string
	 */
	private static function button_classes( $modifier = '' ) {
		$classes = array( 'ffspot-button' );
		if ( '' !== $modifier ) {
			$classes[] = $modifier;
		}
		$extra = FFSPOT_Settings::get( 'class_button' );
		if ( '' !== $extra ) {
			$classes[] = $extra;
		}
		return implode( ' ', $classes );
	}

	/**
	 * One card.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $view View.
	 * @return string
	 */
	public static function card( $post, $view ) {
		$fields     = FFSPOT_Post_Type::get_fields( $post->ID );
		$is_archive = FFSPOT_Query::ARCHIVE === $view;
		$title      = get_the_title( $post );
		$terms      = get_the_terms( $post, FFSPOT_TAXONOMY );
		$excerpt    = has_excerpt( $post ) ? get_the_excerpt( $post ) : '';
		$content    = ( ! $is_archive && '' !== trim( $post->post_content ) ) ? self::content( $post ) : '';
		$button     = '' !== $fields['button'] ? $fields['button'] : FFSPOT_Settings::get( 'button_text' );
		$label      = $fields['partner'] ? (string) FFSPOT_Settings::get( 'partner_label' ) : '';

		$classes = array( 'ffspot-card' );
		if ( $fields['partner'] ) {
			$classes[] = 'ffspot-card--partner';
		}
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$classes[] = 'ffspot-card--' . sanitize_html_class( $term->slug );
			}
		}
		$extra = FFSPOT_Settings::get( 'class_card' );
		if ( '' !== $extra ) {
			$classes[] = $extra;
		}

		$html = '<article class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( '' !== $label ) {
			$html .= '<span class="ffspot-label">' . esc_html( $label ) . '</span>';
		}

		if ( has_post_thumbnail( $post ) ) {
			$html .= '<div class="ffspot-media">' . get_the_post_thumbnail(
				$post,
				'large',
				array(
					'class'    => 'ffspot-image',
					'decoding' => 'async',
					'sizes'    => $is_archive ? '(max-width: 600px) 100vw, 300px' : '(max-width: 900px) 100vw, 520px',
				)
			) . '</div>';
		}

		$html .= '<div class="ffspot-body">';
		$html .= '<div class="ffspot-meta">';
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$html .= '<span class="ffspot-category">' . esc_html( $term->name ) . '</span>';
			}
		}
		$html .= '<span class="ffspot-date">' . esc_html( self::date_text( $post, $fields, $is_archive ) ) . '</span>';
		$html .= '</div>';

		$html .= '<h3 class="ffspot-card-title">' . esc_html( $title ) . '</h3>';

		if ( '' !== $excerpt ) {
			$html .= '<div class="ffspot-excerpt">' . wp_kses_post( wpautop( $excerpt ) ) . '</div>';
		}

		if ( '' !== $content ) {
			$html .= '<details class="ffspot-details"><summary class="ffspot-summary">' . esc_html( FFSPOT_Settings::get( 'details_text' ) ) . '</summary>';
			$html .= '<div class="ffspot-content">' . wp_kses_post( $content ) . '</div></details>';
		}

		if ( '' !== $fields['link'] ) {
			$rel    = array();
			$target = '';
			if ( FFSPOT_Settings::get( 'new_tab' ) ) {
				$target = ' target="_blank"';
				$rel[]  = 'noopener';
			}
			if ( $fields['partner'] ) {
				$rel[] = 'sponsored';
			}
			$rel_attr = $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
			$html    .= '<div class="ffspot-cta"><a class="' . esc_attr( self::button_classes( $is_archive ? 'ffspot-button--text' : '' ) ) . '" href="' . esc_url( $fields['link'] ) . '"' . $target . $rel_attr . '>' . esc_html( $button ) . '</a></div>';
		}

		$html .= '</div></article>';

		/**
		 * Filters the HTML of one card.
		 *
		 * @param string  $html   Card HTML.
		 * @param WP_Post $post   Post.
		 * @param string  $view   View.
		 * @param array   $fields Spotlight fields.
		 */
		return apply_filters( 'ffspot_card_html', $html, $post, $view, $fields );
	}

	/**
	 * "Since November 2026" for current entries, "November 2026" for earlier ones.
	 *
	 * @param WP_Post $post       Post.
	 * @param array   $fields     Spotlight fields.
	 * @param bool    $is_archive Archive view.
	 * @return string
	 */
	private static function date_text( $post, $fields, $is_archive ) {
		$timestamp = get_post_time( 'U', true, $post );
		if ( '' !== $fields['from'] ) {
			$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $fields['from'], wp_timezone() );
			if ( $dt ) {
				$timestamp = $dt->getTimestamp();
			}
		}
		/* translators: date format for month and year, see https://www.php.net/manual/datetime.format.php */
		$month = wp_date( _x( 'F Y', 'month and year', 'fines-finest-spotlight' ), $timestamp );
		if ( $is_archive ) {
			return $month;
		}
		/* translators: %s: month and year */
		return sprintf( __( 'Since %s', 'fines-finest-spotlight' ), $month );
	}

	/**
	 * Post content prepared for output. Avoids the_content to stay out of other plugins' way.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	private static function content( $post ) {
		$content = do_blocks( $post->post_content );
		$content = wptexturize( $content );
		$content = wpautop( $content );
		$content = shortcode_unautop( $content );
		$content = do_shortcode( $content );
		$content = wp_filter_content_tags( $content );
		return $content;
	}

	/**
	 * What the editor shows when the block has nothing to display.
	 *
	 * @param array $a Normalized attributes.
	 * @return string
	 */
	private static function preview_notice( $a ) {
		if ( FFSPOT_Query::ARCHIVE === $a['view'] ) {
			$text = __( 'No earlier spotlights yet. Entries show up here once they are no longer current.', 'fines-finest-spotlight' );
		} else {
			$text = __( 'No current spotlights. Entries show up here when they are published, checked as current and inside their date range.', 'fines-finest-spotlight' );
		}
		if ( '' !== $a['category'] ) {
			/* translators: %s: category slugs */
			$text .= ' ' . sprintf( __( 'Category filter: %s.', 'fines-finest-spotlight' ), $a['category'] );
		}
		$text .= ' ' . __( 'On the website this block stays invisible until there is something to show.', 'fines-finest-spotlight' );

		return '<div class="ffspot ffspot-empty"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Whether the current request renders a block preview for the editor.
	 *
	 * @return bool
	 */
	public static function is_block_preview() {
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}
		$route = '';
		if ( isset( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			$route = (string) $GLOBALS['wp']->query_vars['rest_route'];
		}
		return false !== strpos( $route, '/block-renderer/' );
	}
}
