<?php
/**
 * Main MetaFoundry class.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

final class MetaFoundry {

    private static $instance = null;

    /**
     * Get plugin instance.
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Initialize plugin components.
     */
    private function __construct() {

        add_action(
            'init',
            array( $this, 'register_field_group_post_type' )
        );

        // Load core components.
        require_once METAFOUNDRY_PATH . 'includes/class-metafoundry-location-rules.php';
        require_once METAFOUNDRY_PATH . 'includes/class-metafoundry-api.php';

        // Load field rendering components.
        require_once METAFOUNDRY_PATH . 'includes/fields/class-metafoundry-repeater.php';
        require_once METAFOUNDRY_PATH . 'includes/fields/class-metafoundry-flexible-content.php';
        require_once METAFOUNDRY_PATH . 'includes/fields/class-metafoundry-field-renderer.php';
        require_once METAFOUNDRY_PATH . 'includes/fields/class-metafoundry-field-sanitizer.php';

        // Load editor integration.
        require_once METAFOUNDRY_PATH . 'includes/class-metafoundry-fields.php';

        new MetaFoundry_Fields();

        if ( is_admin() ) {
            require_once METAFOUNDRY_PATH . 'includes/class-metafoundry-admin.php';

            new MetaFoundry_Admin();
        }
    }

    /**
     * Register internal field group storage.
     */
    public function register_field_group_post_type() {

        if ( post_type_exists( 'metafoundry_group' ) ) {
            return;
        }

        register_post_type(
            'metafoundry_group',
            array(
                'labels' => array(
                    'name'          => __( 'MetaFoundry Field Groups', 'metafoundry' ),
                    'singular_name' => __( 'MetaFoundry Field Group', 'metafoundry' ),
                ),

                'public'       => false,
                'publicly_queryable'  => false,
                'show_ui'      => false,
                'show_in_menu' => false,
                'show_in_rest' => false,
                'exclude_from_search' => true,

                'supports' => array( 'title' ),

                'rewrite'   => false,
                'query_var' => false,
            )
        );
    }
}
