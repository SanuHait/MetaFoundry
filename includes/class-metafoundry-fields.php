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

        wp_enqueue_style(
            'metafoundry-admin',
            METAF_URL . 'admin/assets/css/admin.css',
            array(),
            filemtime( METAF_PATH . 'admin/assets/css/admin.css' )
        );

        wp_enqueue_script(
            'metafoundry-media-picker',
            METAF_URL . 'admin/assets/js/media-picker.js',
            array( 'jquery' ),
            filemtime( METAF_PATH . 'admin/assets/js/media-picker.js' ),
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
     */
    private function render_field( $field, $value, $post_id ) {

        $name = sanitize_key( $field['name'] );
        $type = sanitize_key( $field['type'] );

        $label = isset( $field['label'] )
            ? $field['label']
            : $name;

        $instructions = isset( $field['instructions'] )
            ? $field['instructions']
            : '';

        $required = ! empty( $field['required'] );

        $input_name = 'mf_fields[' . $name . ']';
        $input_id   = 'mf_field_' . $post_id . '_' . $name;

        $choices = array();

        if ( ! empty( $field['choices'] ) ) {

            $lines = explode( "\n", $field['choices'] );

            foreach ( $lines as $line ) {

                $line = trim( $line );

                if ( '' === $line ) {
                    continue;
                }

                $parts = explode( ':', $line, 2 );

                $choice_value = trim( $parts[0] );

                $choice_label = isset( $parts[1] )
                    ? trim( $parts[1] )
                    : $choice_value;

                if ( '' !== $choice_value ) {
                    $choices[ $choice_value ] = $choice_label;
                }
            }
        }

        echo '<div class="mf-editor-field" style="margin-bottom:20px;">';

        echo '<label for="' . esc_attr( $input_id ) . '" style="display:block;font-weight:600;margin-bottom:7px;">';

        echo esc_html( $label );

        if ( $required ) {
            echo ' <span style="color:#d63638;">*</span>';
        }

        echo '</label>';

        switch ( $type ) {

            case 'textarea':

                printf(
                    '<textarea id="%1$s" name="%2$s" class="widefat" rows="4" %3$s>%4$s</textarea>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    $required ? 'required' : '',
                    esc_textarea( $value )
                );

                break;

            case 'number':

                printf(
                    '<input type="number" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value ),
                    $required ? 'required' : ''
                );

                break;

            case 'email':

                printf(
                    '<input type="email" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value ),
                    $required ? 'required' : ''
                );

                break;

            case 'url':

                printf(
                    '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value ),
                    $required ? 'required' : ''
                );

                break;

            case 'wysiwyg':

                wp_editor(
                    $value,
                    $input_id,
                    array(
                        'textarea_name' => $input_name,
                        'textarea_rows' => 6,
                        'media_buttons' => true,
                        'teeny'         => false,
                    )
                );

                break;

            case 'select':

                echo '<select id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $input_name ) . '" class="widefat" ' . ( $required ? 'required' : '' ) . '>';

                echo '<option value="">Select an option</option>';

                foreach ( $choices as $choice_value => $choice_label ) {

                    echo '<option value="' . esc_attr( $choice_value ) . '" ';

                    selected( $value, $choice_value );

                    echo '>' . esc_html( $choice_label ) . '</option>';
                }

                echo '</select>';

                break;

            case 'radio':

                foreach ( $choices as $choice_value => $choice_label ) {

                    echo '<label style="display:block;margin:7px 0;">';

                    echo '<input type="radio" name="' . esc_attr( $input_name ) . '" value="' . esc_attr( $choice_value ) . '" ';

                    checked( $value, $choice_value );

                    echo '>';

                    echo ' ' . esc_html( $choice_label );

                    echo '</label>';
                }

                break;

            case 'checkbox':

                $selected_values = is_array( $value ) ? $value : array();

                foreach ( $choices as $choice_value => $choice_label ) {

                    echo '<label style="display:block;margin:7px 0;">';

                    echo '<input type="checkbox" name="' . esc_attr( $input_name ) . '[]" value="' . esc_attr( $choice_value ) . '" ';

                    checked(
                        in_array( $choice_value, $selected_values, true )
                    );

                    echo '>';

                    echo ' ' . esc_html( $choice_label );

                    echo '</label>';
                }

                break;

            case 'image':
                $image_url = $value
                    ? wp_get_attachment_image_url( absint( $value ), 'thumbnail' )
                    : '';

                echo '<div class="mf-image-field">';

                printf(
                    '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" class="mf-image-id">',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value )
                );

                echo '<div class="mf-image-preview">';

                if ( $image_url ) {
                    printf(
                        '<div class="mf-image-preview-item">
                            <img src="%1$s" alt="">
                            <button type="button" class="mf-remove-image" aria-label="%2$s">&times;</button>
                        </div>',
                        esc_url( $image_url ),
                        esc_attr__( 'Remove image', 'metafoundry' )
                    );
                }

                echo '</div>';

                echo '<button type="button" class="button mf-select-image">';
                esc_html_e( 'Select Image', 'metafoundry' );
                echo '</button>';

                echo '</div>';
                break;
            case 'link':

                printf(
                    '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="widefat" placeholder="https://example.com">',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value )
                );

                break;

            case 'text':
            default:

                printf(
                    '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value ),
                    $required ? 'required' : ''
                );

                break;
        }

        if ( '' !== $instructions ) {

            echo '<p class="description">';

            echo esc_html( $instructions );

            echo '</p>';
        }

        echo '</div>';
    }

    /**
     * Save field values.
     */
    public function save_field_values( $post_id, $post ) {

        if ( ! $post || ! in_array( $post->post_type, $this->supported_post_types, true ) ) {
            return;
        }

        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $groups = MetaFoundry_Location_Rules::get_matching_groups(
            $post_id
        );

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

                // Do not overwrite existing values if a field was not submitted.
                if ( ! array_key_exists( $name, $submitted ) ) {
                    continue;
                }

                $raw_value = $submitted[ $name ];

                switch ( $type ) {

                    case 'textarea':
                    case 'text':
                    case 'select':
                    case 'radio':
                    case 'link':
                        $value = is_scalar( $raw_value )
                            ? sanitize_text_field( (string) $raw_value )
                            : '';
                        break;

                    case 'number':
                        $value = is_scalar( $raw_value ) && is_numeric( $raw_value )
                            ? (string) $raw_value
                            : '';
                        break;

                    case 'email':
                        $value = is_scalar( $raw_value )
                            ? sanitize_email( $raw_value )
                            : '';
                        break;

                    case 'url':
                        $value = is_scalar( $raw_value )
                            ? esc_url_raw( $raw_value )
                            : '';
                        break;

                    case 'wysiwyg':
                        $value = is_scalar( $raw_value )
                            ? wp_kses_post( $raw_value )
                            : '';
                        break;

                    case 'image':
                        $value = absint( $raw_value );
                        break;

                    case 'checkbox':
                        $value = is_array( $raw_value )
                            ? array_map( 'sanitize_text_field', $raw_value )
                            : array();
                        break;

                    default:
                        $value = '';
                        break;
                }

                update_post_meta(
                    $post_id,
                    $meta_key,
                    $value
                );
            }
        }
    }
}
