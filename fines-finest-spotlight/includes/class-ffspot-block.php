<?php
/**
 * Block registration. The block renders through FFSPOT_Render, like the shortcode.
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the block fines-finest/spotlight.
 */
class FFSPOT_Block {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Registers the block from block.json and points its editor script to the bundled translations.
	 *
	 * WordPress up to 6.8 looks for script translations only in wp-content/languages/plugins
	 * unless a path is given. Without it the German texts in /languages would be missing in the block editor.
	 */
	public static function register() {
		$block = register_block_type(
			FFSPOT_DIR . 'blocks/spotlight',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);

		if ( $block && ! empty( $block->editor_script_handles ) ) {
			foreach ( $block->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'fines-finest-spotlight', FFSPOT_DIR . 'languages' );
			}
		}
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$atts = array(
			'view'         => isset( $attributes['view'] ) ? $attributes['view'] : 'current',
			'category'     => isset( $attributes['category'] ) ? $attributes['category'] : '',
			'limit'        => isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0,
			'title'        => isset( $attributes['title'] ) ? $attributes['title'] : '',
			'intro'        => isset( $attributes['intro'] ) ? $attributes['intro'] : '',
			'header'       => ! isset( $attributes['header'] ) || ! empty( $attributes['header'] ),
			'archive_url'  => isset( $attributes['archiveUrl'] ) ? $attributes['archiveUrl'] : '',
			'archive_text' => isset( $attributes['archiveText'] ) ? $attributes['archiveText'] : '',
			'anchor'       => isset( $attributes['sectionId'] ) ? $attributes['sectionId'] : '',
			'class'        => ( ! empty( $attributes['align'] ) && is_string( $attributes['align'] ) ) ? 'align' . $attributes['align'] : '',
		);

		$context = FFSPOT_Render::is_block_preview() ? 'preview' : 'frontend';
		return FFSPOT_Render::render( $atts, $context );
	}
}
