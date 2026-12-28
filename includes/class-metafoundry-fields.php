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

        add_action(
            'admin_notices',
            array( $this, 'display_validation_errors' )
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
            METAFOUNDRY_URL . 'admin/assets/css/admin.css',
            array(),
            filemtime( METAFOUNDRY_PATH . 'admin/assets/css/admin.css' )
        );

        wp_enqueue_script(
            'metafoundry-media-picker',
            METAFOUNDRY_URL . 'admin/assets/js/media-picker.js',
            array( 'jquery' , 'jquery-ui-sortable'),
            filemtime( METAFOUNDRY_PATH . 'admin/assets/js/media-picker.js' ),
            true
        );

        wp_enqueue_script(
            'jquery-ui-sortable'
        );

        wp_enqueue_script(
            'metafoundry-field-editor',
            METAFOUNDRY_URL . 'admin/assets/js/field-editor.js',
            array( 'jquery', 'jquery-ui-sortable', 'wp-editor' ),
            filemtime( METAFOUNDRY_PATH . 'admin/assets/js/field-editor.js' ),
            true
        );
        wp_enqueue_script(
            'metafoundry-conditional-logic',
            METAFOUNDRY_URL . 'admin/assets/js/conditional-logic.js',
            array( 'jquery' ),
            filemtime( METAFOUNDRY_PATH . 'admin/assets/js/conditional-logic.js' ),
            true
        );
        wp_enqueue_script(
            'metafoundry-field-validation',
            METAFOUNDRY_URL . 'admin/assets/js/field-validation.js',
            array( 'jquery', 'wp-editor', 'wp-data', 'wp-edit-post' ),
            filemtime( METAFOUNDRY_PATH . 'admin/assets/js/field-validation.js' ),
            true
        );

        wp_enqueue_script(
            'metafoundry-import-export',
            METAFOUNDRY_URL . 'admin/assets/js/import-export.js',
            array( 'jquery' ),
            METAFOUNDRY_VERSION,
            true
        );
    }

    /**
     * Display MetaFoundry validation errors.
     */
    public function display_validation_errors() {

        global $pagenow;

        if ( ! in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        $post_id = isset( $_GET['post'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID used to display validation feedback.
            ? absint( $_GET['post'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID used to display validation feedback.
            : 0;

        if ( ! $post_id ) {
            return;
        }

        $transient_key = 'metafoundry_validation_errors_' . get_current_user_id() . '_' . $post_id;

        $errors = get_transient( $transient_key );

        if ( empty( $errors ) || ! is_array( $errors ) ) {
            return;
        }

        delete_transient( $transient_key );

        echo '<div class="notice notice-error is-dismissible">';
        echo '<p><strong>' . esc_html__( 'MetaFoundry validation failed:', 'metafoundry' ) . '</strong></p>';
        echo '<ul>';

        foreach ( $errors as $error ) {
            echo '<li>' . esc_html( $error ) . '</li>';
        }

        echo '</ul>';
        echo '</div>';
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
                'metafoundry_group_' . $group->ID,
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
            '_metafoundry_fields',
            true
        );

        if ( ! is_array( $fields ) || empty( $fields ) ) {
            echo '<p>No fields have been configured for this group.</p>';
            return;
        }

        wp_nonce_field(
            'metafoundry_save_group_' . $group_id,
            'metafoundry_nonce_' . $group_id
        );

        echo '<div class="metafoundry-post-fields">';

        foreach ( $fields as $field ) {

            if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
                continue;
            }

            $name = sanitize_key( $field['name'] );

            $value = get_post_meta(
                $post->ID,
                '_metafoundry_field_' . $name,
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

        $input_name = 'metafoundry_fields[' . $name . ']';

        $input_id = 'metafoundry_field_' . $post_id . '_' . $name;

        MetaFoundry_Field_Renderer::render(
            $field,
            $value,
            $post_id,
            $input_name,
            $input_id
        );
    }

    /**
     * Determine whether a field's conditional rules are satisfied.
     *
     * @param array $field     Field configuration.
     * @param array $submitted Submitted field values.
     * @return bool
     */
    private function should_validate_field( $field, $submitted ) {

        $conditions = isset( $field['conditional_logic'] )
            && is_array( $field['conditional_logic'] )
                ? $field['conditional_logic']
                : array();

        // Fields without conditional logic should always be validated.
        if ( empty( $conditions['enabled'] ) ) {
            return true;
        }

        $rules = isset( $conditions['rules'] )
            && is_array( $conditions['rules'] )
                ? $conditions['rules']
                : array();

        if ( empty( $rules ) ) {
            return true;
        }

        $results = array();

        foreach ( $rules as $rule ) {

            $controller = isset( $rule['field'] )
                ? sanitize_key( $rule['field'] )
                : '';

            $operator = isset( $rule['operator'] )
                ? sanitize_key( $rule['operator'] )
                : '';

            $expected = isset( $rule['value'] )
                ? (string) $rule['value']
                : '';

            if ( ! $controller ) {
                $results[] = false;
                continue;
            }

            $actual = isset( $submitted[ $controller ] )
                ? $submitted[ $controller ]
                : '';

            $actual_string = is_scalar( $actual )
                ? (string) $actual
                : '';

            $has_value = is_array( $actual )
                ? ! empty( $actual )
                : ( '' !== trim( $actual_string ) );

            switch ( $operator ) {

                case 'has_value':
                    $matched = $has_value;
                    break;

                case 'has_no_value':
                    $matched = ! $has_value;
                    break;

                case 'equals':
                    $matched = $actual_string === $expected;
                    break;

                case 'not_equals':
                    $matched = $actual_string !== $expected;
                    break;

                case 'contains':
                    $matched = is_array( $actual )
                        ? in_array( $expected, $actual, true )
                        : false !== strpos( $actual_string, $expected );
                    break;

                case 'not_contains':
                    $matched = is_array( $actual )
                        ? ! in_array( $expected, $actual, true )
                        : false === strpos( $actual_string, $expected );
                    break;

                case 'greater_than':
                    $matched = is_numeric( $actual_string )
                        && is_numeric( $expected )
                        && (float) $actual_string > (float) $expected;
                    break;

                case 'less_than':
                    $matched = is_numeric( $actual_string )
                        && is_numeric( $expected )
                        && (float) $actual_string < (float) $expected;
                    break;

                case 'matches_pattern':
                    $matched = 1 === @preg_match(
                        $expected,
                        $actual_string
                    );
                    break;

                default:
                    $matched = false;
                    break;
            }

            $results[] = $matched;
        }

        $logic = isset( $conditions['logic'] )
            ? $conditions['logic']
            : 'all';

        return 'any' === $logic
            ? in_array( true, $results, true )
            : ! in_array( false, $results, true );
    }

    /**
     * Recursively validate a field and its nested subfields.
     *
     * @param array $field Field configuration.
     * @param mixed $value Submitted value.
     * @return array Validation errors.
     */
    private function validate_nested_field( $field, $value ) {

        $errors = array();

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';

        // Validate the current field.
        $error = $this->validate_field_value( $field, $value );

        if ( '' !== $error ) {
            $errors[] = $error;
        }

        // Group fields.
        if ( 'group' === $type && is_array( $value ) ) {

            $sub_fields = isset( $field['sub_fields'] )
                && is_array( $field['sub_fields'] )
                    ? $field['sub_fields']
                    : array();

            foreach ( $sub_fields as $sub_field ) {

                if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                    continue;
                }

                $sub_name = sanitize_key( $sub_field['name'] );

                if ( ! $this->should_validate_field( $sub_field, $value ) ) {
                    continue;
                }

                $sub_value = array_key_exists( $sub_name, $value )
                    ? $value[ $sub_name ]
                    : '';

                $errors = array_merge(
                    $errors,
                    $this->validate_nested_field( $sub_field, $sub_value )
                );
            }
        }

        // Repeater fields.
        if ( 'repeater' === $type && is_array( $value ) ) {

            $sub_fields = isset( $field['sub_fields'] )
                && is_array( $field['sub_fields'] )
                    ? $field['sub_fields']
                    : array();

            foreach ( $value as $row ) {

                if ( ! is_array( $row ) ) {
                    continue;
                }

                foreach ( $sub_fields as $sub_field ) {

                    if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                        continue;
                    }

                    $sub_name = sanitize_key( $sub_field['name'] );

                    if ( ! $this->should_validate_field( $sub_field, $row ) ) {
                        continue;
                    }

                    $sub_value = array_key_exists( $sub_name, $row )
                        ? $row[ $sub_name ]
                        : '';

                    $errors = array_merge(
                        $errors,
                        $this->validate_nested_field( $sub_field, $sub_value )
                    );
                }
            }
        }

        // Flexible Content fields.
        if ( 'flexible_content' === $type && is_array( $value ) ) {

            $layouts = isset( $field['layouts'] )
                && is_array( $field['layouts'] )
                    ? $field['layouts']
                    : array();

            foreach ( $value as $row ) {

                if ( ! is_array( $row ) || empty( $row['acf_fc_layout'] ) ) {
                    continue;
                }

                $layout_name = sanitize_key( $row['acf_fc_layout'] );
                $layout = null;

                foreach ( $layouts as $configured_layout ) {

                    if (
                        is_array( $configured_layout ) &&
                        $layout_name === sanitize_key( $configured_layout['name'] ?? '' )
                    ) {
                        $layout = $configured_layout;
                        break;
                    }
                }

                if ( ! is_array( $layout ) ) {
                    continue;
                }

                $layout_values = isset( $row[ $layout_name ] )
                    && is_array( $row[ $layout_name ] )
                        ? $row[ $layout_name ]
                        : array();

                foreach ( $layout['sub_fields'] ?? array() as $sub_field ) {

                    if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                        continue;
                    }

                    $sub_name = sanitize_key( $sub_field['name'] );

                    if ( ! $this->should_validate_field( $sub_field, $layout_values ) ) {
                        continue;
                    }

                    $sub_value = array_key_exists( $sub_name, $layout_values )
                        ? $layout_values[ $sub_name ]
                        : '';

                    $errors = array_merge(
                        $errors,
                        $this->validate_nested_field( $sub_field, $sub_value )
                    );
                }
            }
        }

        return $errors;
    }

    /**
     * Preserve existing values for nested fields hidden by conditional logic.
     *
     * @param array $field         Field configuration.
     * @param mixed $new_value     Newly submitted value.
     * @param mixed $existing_value Previously saved value.
     * @return mixed
     */
    private function preserve_hidden_nested_values( $field, $new_value, $existing_value ) {

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';

        // Group fields.
        if ( 'group' === $type && is_array( $new_value ) ) {

            $existing_value = is_array( $existing_value )
                ? $existing_value
                : array();

            foreach ( $field['sub_fields'] ?? array() as $sub_field ) {

                if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                    continue;
                }

                $name = sanitize_key( $sub_field['name'] );

                if ( ! $this->should_validate_field( $sub_field, $new_value ) ) {

                    if ( array_key_exists( $name, $existing_value ) ) {
                        $new_value[ $name ] = $existing_value[ $name ];
                    } else {
                        unset( $new_value[ $name ] );
                    }

                    continue;
                }

                if ( array_key_exists( $name, $new_value ) ) {
                    $new_value[ $name ] = $this->preserve_hidden_nested_values(
                        $sub_field,
                        $new_value[ $name ],
                        $existing_value[ $name ] ?? ''
                    );
                }
            }
        }

        // Repeater fields.
        if ( 'repeater' === $type && is_array( $new_value ) ) {

            $existing_value = is_array( $existing_value )
                ? $existing_value
                : array();

            foreach ( $new_value as $row_index => &$row ) {

                if ( ! is_array( $row ) ) {
                    continue;
                }

                $existing_row = isset( $existing_value[ $row_index ] )
                    && is_array( $existing_value[ $row_index ] )
                        ? $existing_value[ $row_index ]
                        : array();

                foreach ( $field['sub_fields'] ?? array() as $sub_field ) {

                    if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                        continue;
                    }

                    $name = sanitize_key( $sub_field['name'] );

                    if ( ! $this->should_validate_field( $sub_field, $row ) ) {

                        if ( array_key_exists( $name, $existing_row ) ) {
                            $row[ $name ] = $existing_row[ $name ];
                        } else {
                            unset( $row[ $name ] );
                        }

                        continue;
                    }

                    if ( array_key_exists( $name, $row ) ) {
                        $row[ $name ] = $this->preserve_hidden_nested_values(
                            $sub_field,
                            $row[ $name ],
                            $existing_row[ $name ] ?? ''
                        );
                    }
                }
            }

            unset( $row );
        }

        // Flexible Content fields.
        if ( 'flexible_content' === $type && is_array( $new_value ) ) {

            $existing_value = is_array( $existing_value )
                ? $existing_value
                : array();

            foreach ( $new_value as $row_index => &$row ) {

                if ( ! is_array( $row ) || empty( $row['acf_fc_layout'] ) ) {
                    continue;
                }

                $layout_name = sanitize_key( $row['acf_fc_layout'] );
                $layout_values = isset( $row[ $layout_name ] )
                    && is_array( $row[ $layout_name ] )
                        ? $row[ $layout_name ]
                        : array();

                $existing_row = $existing_value[ $row_index ] ?? array();
                $existing_layout = isset( $existing_row[ $layout_name ] )
                    && is_array( $existing_row[ $layout_name ] )
                        ? $existing_row[ $layout_name ]
                        : array();

                foreach ( $field['layouts'] ?? array() as $layout ) {

                    if (
                        ! is_array( $layout ) ||
                        $layout_name !== sanitize_key( $layout['name'] ?? '' )
                    ) {
                        continue;
                    }

                    foreach ( $layout['sub_fields'] ?? array() as $sub_field ) {

                        if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                            continue;
                        }

                        $name = sanitize_key( $sub_field['name'] );

                        if ( ! $this->should_validate_field( $sub_field, $layout_values ) ) {

                            if ( array_key_exists( $name, $existing_layout ) ) {
                                $layout_values[ $name ] = $existing_layout[ $name ];
                            } else {
                                unset( $layout_values[ $name ] );
                            }

                            continue;
                        }

                        if ( array_key_exists( $name, $layout_values ) ) {
                            $layout_values[ $name ] = $this->preserve_hidden_nested_values(
                                $sub_field,
                                $layout_values[ $name ],
                                $existing_layout[ $name ] ?? ''
                            );
                        }
                    }

                    break;
                }

                $row[ $layout_name ] = $layout_values;
            }

            unset( $row );
        }

        return $new_value;
    }

    /**
     * Determine whether a field value is empty.
     *
     * @param array $field Field configuration.
     * @param mixed $value Submitted value.
     * @return bool
     */
    private function is_field_value_empty( $field, $value ) {

        if (
            isset($field['type']) &&
            'image' === $field['type'] &&
            empty($value)
        ) {
            return true;
        }

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';

        // Checkbox and Gallery require at least one selected item.
        if ( in_array( $type, array( 'checkbox', 'gallery' ), true ) ) {
            return ! is_array( $value ) || empty( $value );
        }

        // Repeater and Flexible Content require at least one row.
        if ( in_array( $type, array( 'repeater', 'flexible_content' ), true ) ) {
            return ! is_array( $value ) || empty( $value );
        }

        // Group is empty when all its subfields are empty.
        if ( 'group' === $type ) {

            if ( ! is_array( $value ) ) {
                return true;
            }

            foreach ( $field['sub_fields'] ?? array() as $sub_field ) {

                if ( empty( $sub_field['name'] ) ) {
                    continue;
                }

                $name = sanitize_key( $sub_field['name'] );
                $sub_value = $value[ $name ] ?? '';

                if ( ! $this->is_field_value_empty( $sub_field, $sub_value ) ) {
                    return false;
                }
            }

            return true;
        }

        // Scalar values.
        return null === $value || (
            is_scalar( $value ) && '' === trim( (string) $value )
        );
    }

    /**
     * Validate a submitted field value.
     *
     * @param array $field Field configuration.
     * @param mixed $value Submitted value.
     * @return string Empty string when valid, otherwise an error message.
     */
    private function validate_field_value( $field, $value ) {

        $label = ! empty( $field['label'] )
            ? $field['label']
            : 'This field';

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';

        $validation = isset( $field['validation'] )
            && is_array( $field['validation'] )
                ? $field['validation']
                : array();

        $custom_message = ! empty( $validation['error_message'] )
            ? sanitize_text_field( $validation['error_message'] )
            : '';

        // Determine whether the submitted value is empty.
        $is_empty = $this->is_field_value_empty(
            $field,
            $value
        );

        // Required validation.
        if ( ! empty( $field['required'] ) && $is_empty ) {
            return $custom_message ?: sprintf(
                '%s is required.',
                $label
            );
        }

        // Optional empty values do not need further validation.
        if ( $is_empty ) {
            return '';
        }

        // Validate Image attachment.
        if ( 'image' === $type && ! $this->is_valid_image_attachment( $value ) ) {
            return $custom_message ?: sprintf(
                '%s must be a valid image.',
                $label
            );
        }

        // Validate Gallery attachments.
        if ( 'gallery' === $type ) {

            if ( ! is_array( $value ) ) {
                return $custom_message ?: sprintf(
                    '%s must contain valid images.',
                    $label
                );
            }

            foreach ( $value as $attachment_id ) {

                if ( ! $this->is_valid_image_attachment( $attachment_id ) ) {
                    return $custom_message ?: sprintf(
                        '%s contains an invalid image.',
                        $label
                    );
                }
            }
        }

        // Only scalar values are supported by this initial validator.
        if ( ! is_scalar( $value ) ) {
            return '';
        }

        $value = (string) $value;

        // Minimum and maximum length.
        if ( in_array( $type, array( 'text', 'textarea', 'wysiwyg' ), true ) ) {

            // Remove HTML markup before calculating WYSIWYG content length.
            $length_value = 'wysiwyg' === $type
                ? wp_strip_all_tags( $value )
                : $value;

            $length = function_exists( 'mb_strlen' )
                ? mb_strlen( $length_value )
                : strlen( $length_value );

            if (
                isset( $validation['min_length'] ) &&
                '' !== (string) $validation['min_length'] &&
                $length < absint( $validation['min_length'] )
            ) {
                return $custom_message ?: sprintf(
                    '%s must contain at least %d characters.',
                    $label,
                    absint( $validation['min_length'] )
                );
            }

            if (
                isset( $validation['max_length'] ) &&
                '' !== (string) $validation['max_length'] &&
                $length > absint( $validation['max_length'] )
            ) {
                return $custom_message ?: sprintf(
                    '%s must not exceed %d characters.',
                    $label,
                    absint( $validation['max_length'] )
                );
            }
        }

        // Numeric validation.
        if ( 'number' === $type ) {

            if ( ! is_numeric( $value ) ) {
                return $custom_message ?: sprintf(
                    '%s must be a valid number.',
                    $label
                );
            }

            $numeric_value = (float) $value;

            if (
                isset( $validation['min_value'] ) &&
                '' !== (string) $validation['min_value'] &&
                $numeric_value < (float) $validation['min_value']
            ) {
                return $custom_message ?: sprintf(
                    '%s must be at least %s.',
                    $label,
                    $validation['min_value']
                );
            }

            if (
                isset( $validation['max_value'] ) &&
                '' !== (string) $validation['max_value'] &&
                $numeric_value > (float) $validation['max_value']
            ) {
                return $custom_message ?: sprintf(
                    '%s must not exceed %s.',
                    $label,
                    $validation['max_value']
                );
            }
        }

        // Email validation.
        if ( 'email' === $type && ! is_email( $value ) ) {
            return $custom_message ?: sprintf(
                '%s must be a valid email address.',
                $label
            );
        }

        // URL validation.
        if (
            in_array( $type, array( 'url', 'link' ), true ) &&
            ! wp_http_validate_url( $value )
        ) {
            return $custom_message ?: sprintf(
                '%s must be a valid URL.',
                $label
            );
        }

        return '';
    }
    private function is_valid_image_attachment($attachment_id) {
        $attachment_id = absint($attachment_id);

        if (!$attachment_id) {
            return false;
        }

        $attachment = get_post($attachment_id);

        return (
            $attachment instanceof WP_Post &&
            'attachment' === $attachment->post_type &&
            wp_attachment_is_image($attachment_id)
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
        $all_validation_errors = array();

        foreach ( $groups as $group ) {

            $group_id = $group->ID;
            $nonce_name = 'metafoundry_nonce_' . $group_id;

            if ( ! isset( $_POST[ $nonce_name ] ) ) {
                continue;
            }

            $nonce = sanitize_text_field(
                wp_unslash( $_POST[ $nonce_name ] )
            );

            if ( ! wp_verify_nonce( $nonce, 'metafoundry_save_group_' . $group_id ) ) {
                continue;
            }

            $fields = get_post_meta(
                $group_id,
                '_metafoundry_fields',
                true
            );

            if ( ! is_array( $fields ) ) {
                continue;
            }

            $submitted = isset( $_POST['metafoundry_fields'] ) && is_array( $_POST['metafoundry_fields'] )
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized by MetaFoundry_Field_Sanitizer before storage.
                ? wp_unslash( $_POST['metafoundry_fields'] )
                : array();

            // Validate the complete field group before saving any values.
            $validation_errors = array();

            foreach ( $fields as $field ) {
                if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
                    continue;
                }

                $name = sanitize_key( $field['name'] );

                // Skip validation when conditional rules are not satisfied.
                if ( ! $this->should_validate_field( $field, $submitted ) ) {
                    continue;
                }

                $value = array_key_exists( $name, $submitted )
                    ? $submitted[ $name ]
                    : '';

                $field_errors = $this->validate_nested_field(
                    $field,
                    $value
                );

                if ( ! empty( $field_errors ) ) {
                    $validation_errors = array_merge(
                        $validation_errors,
                        $field_errors
                    );
                }
            }

            // Do not save this group if any field is invalid.
            if ( ! empty( $validation_errors ) ) {
                $all_validation_errors = array_merge(
                    $all_validation_errors,
                    $validation_errors
                );

                continue;
            }
            foreach ( $fields as $field ) {

                if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
                    continue;
                }

                $name = sanitize_key( $field['name'] );
                $type = sanitize_key( $field['type'] );
                $meta_key = '_metafoundry_field_' . $name;

                // Do not save fields hidden by conditional logic.
                if ( ! $this->should_validate_field( $field, $submitted ) ) {
                    continue;
                }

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
                $existing_value = get_post_meta(
                    $post_id,
                    $meta_key,
                    true
                );

                $value = $this->preserve_hidden_nested_values(
                    $field,
                    $value,
                    $existing_value
                );

                update_post_meta(
                    $post_id,
                    $meta_key,
                    $value
                );
            }
        }
        if ( ! empty( $all_validation_errors ) ) {
            set_transient(
                'metafoundry_validation_errors_' . get_current_user_id() . '_' . $post_id,
                $all_validation_errors,
                60
            );
        } else {
            delete_transient(
                'metafoundry_validation_errors_' . get_current_user_id() . '_' . $post_id
            );
        }
    }
}
