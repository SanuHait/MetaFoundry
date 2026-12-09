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

/**
 * Retrieve a MetaFoundry field value.
 *
 * @param string   $field_name Field name.
 * @param int|null $post_id    Post ID.
 * @return mixed
 */
function mf_get_field( $field_name, $post_id = null ) {

    $field_name = sanitize_key( $field_name );

    if ( empty( $field_name ) ) {
        return '';
    }

    if ( null === $post_id ) {
        $post_id = get_the_ID();
    }

    $post_id = absint( $post_id );

    if ( ! $post_id ) {
        return '';
    }

    return get_post_meta(
        $post_id,
        '_mf_field_' . $field_name,
        true
    );
}
