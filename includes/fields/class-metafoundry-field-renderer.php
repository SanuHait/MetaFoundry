<?php
/**
 * MetaFoundry Field Renderer.
 *
 * Handles rendering of individual field types.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Field_Renderer {

    /**
     * Render a field.
     *
     * @param array  $field      Field configuration.
     * @param mixed  $value      Saved field value.
     * @param int    $post_id    Current post ID.
     * @param string $input_name Input name.
     * @param string $input_id   Input ID.
     */
    public static function render( $field, $value, $post_id, $input_name, $input_id ) {

        $name = isset( $field['name'] )
            ? sanitize_key( $field['name'] )
            : '';

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';

        $label = isset( $field['label'] )
            ? $field['label']
            : $name;

        $instructions = isset( $field['instructions'] )
            ? $field['instructions']
            : '';

        $required = ! empty( $field['required'] );

        $validation = isset( $field['validation'] )
            && is_array( $field['validation'] )
                ? $field['validation']
                : array();

        $validation = wp_parse_args(
            $validation,
            array(
                'min_length'       => '',
                'max_length'       => '',
                'min_value'        => '',
                'max_value'        => '',
                'email_validation' => 0,
                'url_validation'   => 0,
                'error_message'    => '',
            )
        );

        $conditional_logic = isset( $field['conditional_logic'] )
            && is_array( $field['conditional_logic'] )
                ? $field['conditional_logic']
                : array();

        $has_conditional_logic = ! empty( $conditional_logic['enabled'] );

        // Delegate repeater fields to the dedicated repeater class.
        if ( 'repeater' === $type ) {

            MetaFoundry_Repeater::render(
                $field,
                $value,
                $post_id,
                $input_name,
                $input_id
            );

            return;
        }
        // Delegate Group fields to the Group renderer.
        if ( 'group' === $type ) {

            self::render_group(
                $field,
                $value,
                $post_id,
                $input_name,
                $input_id
            );

            return;
        }

        if ( 'flexible_content' === $type ) {

            MetaFoundry_Flexible_Content::render(
                $field,
                $value,
                $post_id,
                $input_name,
                $input_id
            );

            return;
        }

        // Parse field choices.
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

        echo '<div class="metafoundry-editor-field"'
        . ' data-metafoundry-field-name="' . esc_attr( $name ) . '"'
        . ' data-metafoundry-input-name="' . esc_attr( $input_name ) . '"'
        . ' data-metafoundry-required="' . ( $required ? '1' : '0' ) . '"'
        . ' data-metafoundry-validation="' . esc_attr( wp_json_encode( $validation ) ) . '"'
        . ' data-metafoundry-conditional="' . ( $has_conditional_logic ? '1' : '0' ) . '"'
        . ' data-metafoundry-conditions="' . esc_attr( wp_json_encode( $conditional_logic ) ) . '"'
        . ' style="margin-bottom:20px;">';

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
                    esc_textarea( is_scalar( $value ) ? (string) $value : '' )
                );

                break;

            case 'number':

                printf(
                    '<input type="number" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( is_scalar( $value ) ? $value : '' ),
                    $required ? 'required' : ''
                );

                break;

            case 'email':

                printf(
                    '<input type="email" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( is_scalar( $value ) ? $value : '' ),
                    $required ? 'required' : ''
                );

                break;

            case 'url':

                printf(
                    '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( is_scalar( $value ) ? $value : '' ),
                    $required ? 'required' : ''
                );

                break;

            case 'wysiwyg':

                // Repeater templates must use a plain textarea.
                // TinyMCE will be initialized after the row is inserted.
                if ( false !== strpos( $input_id, '__MF_' ) ) {

                    printf(
                        '<textarea id="%1$s" name="%2$s" class="widefat metafoundry-wysiwyg" rows="6">%3$s</textarea>',
                        esc_attr( $input_id ),
                        esc_attr( $input_name ),
                        esc_textarea( is_scalar( $value ) ? (string) $value : '' )
                    );

                } else {

                    wp_editor(
                        is_scalar( $value ) ? (string) $value : '',
                        $input_id,
                        array(
                            'textarea_name' => $input_name,
                            'textarea_rows' => 6,
                            'textarea_class' => 'metafoundry-wysiwyg',
                            'media_buttons' => true,
                            'teeny'         => false,
                        )
                    );
                }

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

                    if ( $required ) {
                        echo ' required';
                    }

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

                echo '<div class="metafoundry-image-field">';

                printf(
                    '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" class="metafoundry-image-id">',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( $value )
                );

                echo '<div class="metafoundry-image-preview">';

                if ( $image_url ) {

                    printf(
                        '<div class="metafoundry-image-preview-item">
                            <img src="%1$s" alt="">
                            <button type="button" class="metafoundry-remove-image" aria-label="%2$s">&times;</button>
                        </div>',
                        esc_url( $image_url ),
                        esc_attr__( 'Remove image', 'metafoundry' )
                    );
                }

                echo '</div>';

                echo '<button type="button" class="button metafoundry-select-image">';
                esc_html_e( 'Select Image', 'metafoundry' );
                echo '</button>';

                echo '</div>';

                break;

            
            case 'gallery':

                $gallery_ids = is_array( $value ) ? $value : array();

                $preview_size = isset( $field['preview_size'] )
                    ? sanitize_key( $field['preview_size'] )
                    : 'thumbnail';

                if ( ! in_array( $preview_size, array( 'thumbnail', 'medium', 'large' ), true ) ) {
                    $preview_size = 'thumbnail';
                }

                echo '<div class="metafoundry-gallery-field">';

                // Hidden inputs store the selected attachment IDs.
                echo '<div class="metafoundry-gallery-inputs" data-input-name="' . esc_attr( $input_name . '[]' ) . '">';

                foreach ( $gallery_ids as $attachment_id ) {

                    $attachment_id = absint( $attachment_id );

                    if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
                        continue;
                    }

                    printf(
                        '<input type="hidden" name="%1$s[]" value="%2$s" class="metafoundry-gallery-id">',
                        esc_attr( $input_name ),
                        esc_attr( $attachment_id )
                    );
                }

                echo '</div>';

                // Gallery image previews.
                echo '<div class="metafoundry-gallery-preview">';

                foreach ( $gallery_ids as $attachment_id ) {

                    $attachment_id = absint( $attachment_id );

                    if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
                        continue;
                    }

                    $image_url = wp_get_attachment_image_url(
                        $attachment_id,
                        $preview_size
                    );

                    if ( ! $image_url ) {
                        continue;
                    }

                    echo '<div class="metafoundry-gallery-item" data-image-id="' . esc_attr( $attachment_id ) . '">';

                    printf(
                        '<img src="%1$s" alt="%2$s">',
                        esc_url( $image_url ),
                        esc_attr( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) )
                    );

                    echo '<span class="metafoundry-gallery-drag dashicons dashicons-move" title="' . esc_attr__( 'Drag to reorder', 'metafoundry' ) . '"></span>';

                    echo '<button type="button" class="metafoundry-gallery-remove" aria-label="' . esc_attr__( 'Remove image', 'metafoundry' ) . '">&times;</button>';

                    echo '</div>';
                }

                echo '</div>';

                // Add images button.
                echo '<button type="button" class="button metafoundry-select-gallery">';
                echo '<span class="dashicons dashicons-images-alt2"></span> ';
                esc_html_e( 'Add Images', 'metafoundry' );
                echo '</button>';

                echo '</div>';

                break;


            case 'link':

                printf(
                    '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="widefat" placeholder="https://example.com">',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( is_scalar( $value ) ? $value : '' )
                );

                break;

            case 'text':
            default:

                printf(
                    '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="widefat" %4$s>',
                    esc_attr( $input_id ),
                    esc_attr( $input_name ),
                    esc_attr( is_scalar( $value ) ? $value : '' ),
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
     * Render a Group field and its child fields.
     *
     * @param array  $field      Group configuration.
     * @param mixed  $value      Saved Group values.
     * @param int    $post_id    Current post ID.
     * @param string $input_name Parent input name.
     * @param string $input_id   Parent input ID.
     */
    private static function render_group( $field, $value, $post_id, $input_name, $input_id ) {

        $sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] )
            ? $field['sub_fields']
            : array();

        $group_values = is_array( $value ) ? $value : array();

        $label = isset( $field['label'] )
            ? $field['label']
            : __( 'Group', 'metafoundry' );

        $instructions = isset( $field['instructions'] )
            ? $field['instructions']
            : '';

        $required = ! empty( $field['required'] );

        $validation = isset( $field['validation'] )
            && is_array( $field['validation'] )
                ? $field['validation']
                : array();

        $validation = wp_parse_args(
            $validation,
            array(
                'min_length'       => '',
                'max_length'       => '',
                'min_value'        => '',
                'max_value'        => '',
                'email_validation' => 0,
                'url_validation'   => 0,
                'error_message'    => '',
            )
        );

        $conditional_logic = isset( $field['conditional_logic'] )
            && is_array( $field['conditional_logic'] )
                ? $field['conditional_logic']
                : array();

        echo '<div class="metafoundry-editor-field metafoundry-editor-group-field"'
            . ' data-metafoundry-field-name="' . esc_attr( sanitize_key( $field['name'] ?? '' ) ) . '"'
            . ' data-metafoundry-required="' . ( $required ? '1' : '0' ) . '"'
            . ' data-metafoundry-validation="' . esc_attr( wp_json_encode( $validation ) ) . '"'
            . ' data-metafoundry-conditional="' . ( ! empty( $conditional_logic['enabled'] ) ? '1' : '0' ) . '"'
            . ' data-metafoundry-conditions="' . esc_attr( wp_json_encode( $conditional_logic ) ) . '">';

        echo '<div class="metafoundry-group-field">';

        echo '<div class="metafoundry-group-heading">';
        echo '<strong>' . esc_html( $label ) . '</strong>';
        echo '</div>';

        if ( '' !== $instructions ) {
            echo '<p class="description">' . esc_html( $instructions ) . '</p>';
        }

        // Ensure an empty Group is also submitted.
        echo '<input type="hidden" name="' . esc_attr( $input_name . '[__metafoundry_group_present]' ) . '" value="1">';

        echo '<div class="metafoundry-group-fields">';

        foreach ( $sub_fields as $sub_field ) {

            if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                continue;
            }

            $sub_name = sanitize_key( $sub_field['name'] );

            $sub_value = array_key_exists( $sub_name, $group_values )
                ? $group_values[ $sub_name ]
                : (
                    in_array( $sub_field['type'], array( 'checkbox', 'gallery', 'repeater', 'group' ), true )
                        ? array()
                        : ''
                );

            $sub_input_name = $input_name . '[' . $sub_name . ']';

            $sub_input_id = $input_id . '_' . $sub_name;

            self::render(
                $sub_field,
                $sub_value,
                $post_id,
                $sub_input_name,
                $sub_input_id
            );
        }

        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

}
