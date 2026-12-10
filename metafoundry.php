<?php
/**
 * Plugin Name: MetaFoundry
 * Plugin URI: https://profiles.wordpress.org/sanuhait/
 * Description: A flexible custom field and content management framework for WordPress.
 * Version: 0.1.0
 * Author: Sanu Hait
 * Author URI: https://profiles.wordpress.org/sanuhait/
 * Text Domain: metafoundry
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

define( 'METAF_VERSION', '0.1.0' );
define( 'METAF_FILE', __FILE__ );
define( 'METAF_PATH', plugin_dir_path( __FILE__ ) );
define( 'METAF_URL', plugin_dir_url( __FILE__ ) );

require_once METAF_PATH . 'includes/class-metafoundry.php';


/**
 * Initialize MetaFoundry.
 */
function metafoundry_init() {
    MetaFoundry::instance();
}
add_action( 'plugins_loaded', 'metafoundry_init' );

/**
 * Plugin activation.
 */
function mf_activate_plugin() {
    add_option( 'mf_version', METAF_VERSION );
}
register_activation_hook( __FILE__, 'mf_activate_plugin' );

/**
 * Plugin deactivation.
 */
function mf_deactivate_plugin() {
    // Preserve user data when deactivated.
}
register_deactivation_hook( __FILE__, 'mf_deactivate_plugin' );

