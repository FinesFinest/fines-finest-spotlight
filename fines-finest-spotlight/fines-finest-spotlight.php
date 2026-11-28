<?php
/**
 * Plugin Name:       Fines Finest Spotlight
 * Plugin URI:        https://github.com/FinesFinest/fines-finest-spotlight
 * Description:       Put products, offers or anything else in the spotlight for a while. Mark an entry as current, set an optional date range and show it with a block or shortcode. What is no longer current moves to the review section by itself.
 * Version:           2.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Fines Finest
 * Author URI:        https://fines-finest.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fines-finest-spotlight
 * Domain Path:       /languages
 *
 * @package FinesFinestSpotlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FFSPOT_VERSION', '2.1.0' );
define( 'FFSPOT_FILE', __FILE__ );
define( 'FFSPOT_DIR', plugin_dir_path( __FILE__ ) );
define( 'FFSPOT_URL', plugin_dir_url( __FILE__ ) );
define( 'FFSPOT_POST_TYPE', 'ffspot_item' );
define( 'FFSPOT_TAXONOMY', 'ffspot_category' );

require_once FFSPOT_DIR . 'includes/class-ffspot-settings.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-post-type.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-query.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-render.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-block.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-cache.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-admin.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-quick.php';
require_once FFSPOT_DIR . 'includes/class-ffspot-migration.php';

/**
 * Plugin bootstrap.
 */
final class FFSPOT_Plugin {

	/**
	 * Wires everything up. Runs on plugins_loaded.
	 */
	public static function init() {
		// No load_plugin_textdomain(): WordPress loads translations by itself, language packs always and bundled files in /languages since 6.8.
		FFSPOT_Post_Type::init();
		FFSPOT_Render::init();
		FFSPOT_Block::init();
		FFSPOT_Cache::init();
		FFSPOT_Settings::init();
		add_action( 'rest_api_init', array( 'FFSPOT_Admin', 'register_rest' ) );

		if ( is_admin() ) {
			FFSPOT_Admin::init();
			FFSPOT_Quick::init();
			FFSPOT_Migration::init();
		}
	}

	/**
	 * Activation: remember the version, show the welcome notice once, schedule the daily check.
	 * Never touches content or settings.
	 */
	public static function activate() {
		if ( ! get_option( 'ffspot_version' ) ) {
			update_option( 'ffspot_welcome', '1', false );
		}
		update_option( 'ffspot_version', FFSPOT_VERSION, false );
		FFSPOT_Cache::schedule_next();
	}

	/**
	 * Deactivation: only the scheduled check goes. Content and settings stay.
	 */
	public static function deactivate() {
		FFSPOT_Cache::unschedule();
	}
}

register_activation_hook( __FILE__, array( 'FFSPOT_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'FFSPOT_Plugin', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'FFSPOT_Plugin', 'init' ) );
