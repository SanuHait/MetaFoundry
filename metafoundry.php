<?php
/**
 * Plugin Name: MetaFoundry
 * Plugin URI: https://github.com/SanuHait/MetaFoundry
 * Description: A flexible custom field management framework for WordPress.
 * Version: 1.0.0
 * Author: Sanu Hait
 * Author URI: https://github.com/SanuHait
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: metafoundry
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Existing public constants retained for backward compatibility.
define( 'METAFOUNDRY_VERSION', '1.0.0' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Existing public constants retained for backward compatibility.
define( 'METAFOUNDRY_FILE', __FILE__ );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Existing public constants retained for backward compatibility.
define( 'METAFOUNDRY_PATH', plugin_dir_path( __FILE__ ) );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Existing public constants retained for backward compatibility.
define( 'METAFOUNDRY_URL', plugin_dir_url( __FILE__ ) );

require_once METAFOUNDRY_PATH . 'includes/class-metafoundry.php';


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
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Existing activation callback retained for backward compatibility.
function metafoundry_activate_plugin() {
    add_option( 'metafoundry_version', METAFOUNDRY_VERSION );
}
register_activation_hook( __FILE__, 'metafoundry_activate_plugin' );

/**
 * Plugin deactivation.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Existing deactivation callback retained for backward compatibility.
function metafoundry_deactivate_plugin() {
    // Preserve user data when deactivated.
}
register_deactivation_hook( __FILE__, 'metafoundry_deactivate_plugin' );

