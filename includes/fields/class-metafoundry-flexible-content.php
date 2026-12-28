<?php
/**
 * MetaFoundry Flexible Content field.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Flexible_Content {

    /**
     * Render a Flexible Content field.
     *
     * @param array  $field      Field configuration.
     * @param mixed  $value      Saved rows.
     * @param int    $post_id    Current post ID.
     * @param string $input_name Parent input name.
     * @param string $input_id   Parent input ID.
     */
    public static function render( $field, $value, $post_id, $input_name, $input_id ) {

        $layouts = isset( $field['layouts'] ) && is_array( $field['layouts'] )
            ? $field['layouts']
            : array();
        $rows = is_array( $value ) ? $value : array();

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

        $token_seed  = preg_replace( '/[^A-Za-z0-9_]/', '_', $input_id );
        $index_token = '__MF_FLEX_INDEX_' . $token_seed . '__';

        echo '<div class="metafoundry-editor-field metafoundry-editor-flexible-field"'
            . ' data-metafoundry-field-name="' . esc_attr( sanitize_key( $field['name'] ?? '' ) ) . '"'
            . ' data-metafoundry-input-name="' . esc_attr( $input_name ) . '"'
            . ' data-metafoundry-required="' . ( $required ? '1' : '0' ) . '"'
            . ' data-metafoundry-validation="' . esc_attr( wp_json_encode( $validation ) ) . '"'
            . ' data-metafoundry-conditional="' . ( ! empty( $conditional_logic['enabled'] ) ? '1' : '0' ) . '"'
            . ' data-metafoundry-conditions="' . esc_attr( wp_json_encode( $conditional_logic ) ) . '">';

        echo '<div class="metafoundry-flexible-content" data-index-token="' . esc_attr( $index_token ) . '">';
        echo '<div class="metafoundry-flexible-content-rows">';

        foreach ( $rows as $row_index => $row ) {
            if ( is_array( $row ) ) {
                self::render_row( $layouts, $row, $input_name, $input_id, $row_index );
            }
        }

        echo '</div>';
        echo '<template class="metafoundry-flexible-content-template">';
        self::render_row( $layouts, array(), $input_name, $input_id, $index_token );
        echo '</template>';
        echo '<button type="button" class="button metafoundry-add-flexible-row">+ Add Content Block</button>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render one content row.
     */
    private static function render_row( $layouts, $row, $input_name, $input_id, $row_index ) {

        $row_name = $input_name . '[' . $row_index . ']';
        $row_id   = $input_id . '_' . $row_index;
        $selected = isset( $row['acf_fc_layout'] )
            ? sanitize_key( $row['acf_fc_layout'] )
            : ( ! empty( $layouts[0]['name'] ) ? sanitize_key( $layouts[0]['name'] ) : '' );

        echo '<div class="metafoundry-flexible-row" data-row-index="' . esc_attr( $row_index ) . '">';
        echo '<div class="metafoundry-flexible-row-header">';
        echo '<strong>Content Block</strong>';
        echo '<button type="button" class="button-link-delete metafoundry-remove-flexible-row">Remove</button>';
        echo '</div>';

        echo '<p class="metafoundry-flexible-layout-selector">';
        echo '<label>Layout</label>';
        echo '<select class="widefat metafoundry-flexible-layout-select" name="' . esc_attr( $row_name . '[acf_fc_layout]' ) . '">';
        echo '<option value="">Select a layout</option>';

        foreach ( $layouts as $layout ) {
            $layout_name = isset( $layout['name'] ) ? sanitize_key( $layout['name'] ) : '';
            if ( '' === $layout_name ) {
                continue;
            }
            echo '<option value="' . esc_attr( $layout_name ) . '" ' . selected( $selected, $layout_name, false ) . '>';
            echo esc_html( $layout['label'] ?? $layout_name );
            echo '</option>';
        }

        echo '</select></p>';

        foreach ( $layouts as $layout ) {
            $layout_name = isset( $layout['name'] ) ? sanitize_key( $layout['name'] ) : '';
            if ( '' === $layout_name ) {
                continue;
            }

            $layout_fields = isset( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] )
                ? $layout['sub_fields']
                : array();
            $layout_value = isset( $row[ $layout_name ] ) && is_array( $row[ $layout_name ] )
                ? $row[ $layout_name ]
                : array();

            echo '<div class="metafoundry-flexible-layout-panel" data-layout="' . esc_attr( $layout_name ) . '" ';
            echo $selected === $layout_name ? '' : 'hidden';
            echo '>';

            foreach ( $layout_fields as $sub_field ) {
                if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                    continue;
                }

                $sub_name = sanitize_key( $sub_field['name'] );
                $sub_value = $layout_value[ $sub_name ] ?? '';

                MetaFoundry_Field_Renderer::render(
                    $sub_field,
                    $sub_value,
                    0,
                    $row_name . '[' . $layout_name . '][' . $sub_name . ']',
                    $row_id . '_' . $layout_name . '_' . $sub_name
                );
            }

            echo '</div>';
        }

        echo '</div>';
    }
}
