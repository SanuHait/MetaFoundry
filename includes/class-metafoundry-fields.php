<?php
/**
 * MetaFoundry Field Integration.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Fields {

    /**
     * Supported post types.
     */
    private $supported_post_types = array(
        'page',
        'post',
        'product',
    );

    /**
     * Constructor.
     */
    public function __construct() {

        add_action(
            'add_meta_boxes',
            array( $this, 'register_meta_boxes' ),
            10,
            2
        );

        add_action(
            'save_post',
            array( $this, 'save_field_values' ),
            10,
            2
        );

        add_action(
            'admin_enqueue_scripts',
            array( $this, 'enqueue_media_assets' )
        );
    }

    /**
     * Load the WordPress media picker on supported post editors.
     */
    public function enqueue_media_assets( $hook ) {

        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        $screen = get_current_screen();

        if (
            ! $screen ||
            ! in_array( $screen->post_type, $this->supported_post_types, true )
        ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_editor();

        wp_enqueue_style(
            'metafoundry-admin',
            METAF_URL . 'admin/assets/css/admin.css',
            array(),
            filemtime( METAF_PATH . 'admin/assets/css/admin.css' )
        );

        wp_enqueue_script(
            'metafoundry-media-picker',
            METAF_URL . 'admin/assets/js/media-picker.js',
            array( 'jquery' , 'jquery-ui-sortable'),
            filemtime( METAF_PATH . 'admin/assets/js/media-picker.js' ),
            true
        );

        wp_enqueue_script(
            'jquery-ui-sortable'
        );

        wp_enqueue_script(
            'metafoundry-field-editor',
            METAF_URL . 'admin/assets/js/field-editor.js',
            array( 'jquery', 'jquery-ui-sortable', 'wp-editor' ),
            filemtime( METAF_PATH . 'admin/assets/js/field-editor.js' ),
            true
        );
        wp_enqueue_script(
            'metafoundry-conditional-logic',
            METAF_URL . 'admin/assets/js/conditional-logic.js',
            array( 'jquery' ),
            filemtime( METAF_PATH . 'admin/assets/js/conditional-logic.js' ),
            true
        );
    }

    /**
     * Get field groups assigned to a post type.
     */
    private function get_field_groups( $post_type, $post_id = 0 ) {

        if ( ! $post_id ) {
            return array();
        }

        return MetaFoundry_Location_Rules::get_matching_groups(
            $post_id
        );
    }

    /**
     * Register matching meta boxes.
     */
    public function register_meta_boxes( $post_type, $post ) {

        if (
            ! $post instanceof WP_Post ||
            ! in_array( $post_type, $this->supported_post_types, true )
        ) {
            return;
        }

        $groups = MetaFoundry_Location_Rules::get_matching_groups( $post->ID );

        foreach ( $groups as $group ) {

            add_meta_box(
                'mf_group_' . $group->ID,
                esc_html( $group->post_title ),
                array( $this, 'render_meta_box' ),
                $post_type,
                'normal',
                'high',
                array(
                    'group_id' => $group->ID,
                )
            );
        }
    }

    /**
     * Render a field group.
     */
    public function render_meta_box( $post, $box ) {

        $group_id = isset( $box['args']['group_id'] )
            ? absint( $box['args']['group_id'] )
            : 0;

        $fields = get_post_meta(
            $group_id,
            '_mf_fields',
            true
        );

        if ( ! is_array( $fields ) || empty( $fields ) ) {
            echo '<p>No fields have been configured for this group.</p>';
            return;
        }

        wp_nonce_field(
            'mf_save_group_' . $group_id,
            'mf_nonce_' . $group_id
        );

        echo '<div class="mf-post-fields">';

        foreach ( $fields as $field ) {

            if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
                continue;
            }

            $name = sanitize_key( $field['name'] );

            $value = get_post_meta(
                $post->ID,
                '_mf_field_' . $name,
                true
            );

            $this->render_field( $field, $value, $post->ID );
        }

        echo '</div>';
    }
    /**
     * Render an individual field.
     *
     * @param array $field   Field configuration.
     * @param mixed $value   Saved field value.
     * @param int   $post_id Current post ID.
     */
    private function render_field( $field, $value, $post_id ) {

        $name = sanitize_key( $field['name'] );

        $input_name = 'mf_fields[' . $name . ']';

        $input_id = 'mf_field_' . $post_id . '_' . $name;

        MetaFoundry_Field_Renderer::render(
            $field,
            $value,
            $post_id,
            $input_name,
            $input_id
        );
    }
    
    /**
     * Save field values.
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post object.
     */
    public function save_field_values( $post_id, $post ) {

        if (
            ! $post ||
            ! in_array( $post->post_type, $this->supported_post_types, true )
        ) {
            return;
        }

        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $groups = MetaFoundry_Location_Rules::get_matching_groups( $post_id );

        foreach ( $groups as $group ) {

            $group_id = $group->ID;
            $nonce_name = 'mf_nonce_' . $group_id;

            if ( ! isset( $_POST[ $nonce_name ] ) ) {
                continue;
            }

            $nonce = sanitize_text_field(
                wp_unslash( $_POST[ $nonce_name ] )
            );

            if ( ! wp_verify_nonce( $nonce, 'mf_save_group_' . $group_id ) ) {
                continue;
            }

            $fields = get_post_meta(
                $group_id,
                '_mf_fields',
                true
            );

            if ( ! is_array( $fields ) ) {
                continue;
            }

            $submitted = isset( $_POST['mf_fields'] ) && is_array( $_POST['mf_fields'] )
                ? wp_unslash( $_POST['mf_fields'] )
                : array();

            foreach ( $fields as $field ) {

                if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
                    continue;
                }

                $name = sanitize_key( $field['name'] );
                $type = sanitize_key( $field['type'] );
                $meta_key = '_mf_field_' . $name;

                // Unchecked checkbox fields should save an empty array.
                if ( 'checkbox' === $type && ! isset( $submitted[ $name ] ) ) {

                    update_post_meta( $post_id, $meta_key, array() );

                    continue;
                }

                // Empty repeater fields should clear previously saved rows.
                if ( 'repeater' === $type && ! isset( $submitted[ $name ] ) ) {

                    update_post_meta( $post_id, $meta_key, array() );

                    continue;
                }

                // Preserve existing values for fields not submitted.
                if ( ! array_key_exists( $name, $submitted ) ) {
                    continue;
                }

                $value = MetaFoundry_Field_Sanitizer::sanitize(
                    $field,
                    $submitted[ $name ]
                );

                update_post_meta(
                    $post_id,
                    $meta_key,
                    $value
                );
            }
        }
    }
}
