<?php
/**
 * MetaFoundry Repeater Field.
 *
 * Handles repeater rows and nested repeater fields.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Repeater {

    /**
     * Render a repeater field.
     *
     * @param array  $field       Field configuration.
     * @param mixed  $value       Saved field value.
     * @param int    $post_id     Current post ID.
     * @param string $input_name  Input name.
     * @param string $input_id    Input ID.
     */
    public static function render( $field, $value, $post_id, $input_name, $input_id ) {

        $sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] )
            ? $field['sub_fields']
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

        // Generate a unique index token for this repeater instance.
        $token_seed = preg_replace(
            '/[^A-Za-z0-9_]/',
            '_',
            $input_id
        );

        $index_token = '__MF_INDEX_' . $token_seed . '__';

        $label = isset( $field['label'] )
            ? $field['label']
            : __( 'Repeater', 'metafoundry' );

        echo '<div class="metafoundry-editor-field metafoundry-editor-repeater-field"'
            . ' data-metafoundry-field-name="' . esc_attr( sanitize_key( $field['name'] ?? '' ) ) . '"'
            . ' data-metafoundry-input-name="' . esc_attr( $input_name ) . '"'
            . ' data-metafoundry-required="' . ( $required ? '1' : '0' ) . '"'
            . ' data-metafoundry-validation="' . esc_attr( wp_json_encode( $validation ) ) . '"'
            . ' data-metafoundry-conditional="' . ( ! empty( $conditional_logic['enabled'] ) ? '1' : '0' ) . '"'
            . ' data-metafoundry-conditions="' . esc_attr( wp_json_encode( $conditional_logic ) ) . '">';

        echo '<div class="metafoundry-repeater" data-index-token="' . esc_attr( $index_token ) . '">';

        echo '<div class="metafoundry-repeater-heading">';
        echo '<strong>' . esc_html( $label ) . '</strong>';
        echo '</div>';

        echo '<div class="metafoundry-repeater-rows">';

        foreach ( $rows as $row_index => $row_value ) {

            if ( ! is_array( $row_value ) ) {
                continue;
            }

            self::render_row(
                $field,
                $row_value,
                $post_id,
                $input_name,
                $input_id,
                $row_index
            );
        }

        echo '</div>';

        // Template used when a new row is added.
        echo '<template class="metafoundry-repeater-template">';

        self::render_row(
            $field,
            array(),
            $post_id,
            $input_name,
            $input_id,
            $index_token
        );

        echo '</template>';

        echo '<button type="button" class="button metafoundry-add-repeater-row">';
        echo '<span class="dashicons dashicons-plus-alt2"></span> ';
        esc_html_e( 'Add Row', 'metafoundry' );
        echo '</button>';

        echo '</div>';

        echo '</div>';
    }

    /**
     * Render one repeater row.
     *
     * @param array        $field      Repeater configuration.
     * @param array        $row_value  Row values.
     * @param int          $post_id    Current post ID.
     * @param string       $input_name Parent input name.
     * @param string       $input_id   Parent input ID.
     * @param int|string   $row_index  Row index or template token.
     */
    private static function render_row( $field, $row_value, $post_id, $input_name, $input_id, $row_index ) {

        $sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] )
            ? $field['sub_fields']
            : array();

        $row_name = $input_name . '[' . $row_index . ']';

        $row_id = $input_id . '_' . $row_index;

        echo '<div class="metafoundry-repeater-row" data-row-index="' . esc_attr( $row_index ) . '">';

        echo '<div class="metafoundry-repeater-row-header">';

        echo '<span class="metafoundry-repeater-drag dashicons dashicons-move" title="' . esc_attr__( 'Drag to reorder', 'metafoundry' ) . '"></span>';

        echo '<strong>' . esc_html__( 'Row', 'metafoundry' ) . '</strong>';

        echo '<button type="button" class="button-link-delete metafoundry-remove-repeater-row">';
        esc_html_e( 'Remove', 'metafoundry' );
        echo '</button>';

        echo '</div>';

        echo '<div class="metafoundry-repeater-row-fields">';

        foreach ( $sub_fields as $sub_field ) {

            if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                continue;
            }

            $sub_name = sanitize_key( $sub_field['name'] );

            $sub_value = isset( $row_value[ $sub_name ] )
                ? $row_value[ $sub_name ]
                : '';

            $sub_input_name = $row_name . '[' . $sub_name . ']';

            $sub_input_id = $row_id . '_' . $sub_name;

            MetaFoundry_Field_Renderer::render(
                $sub_field,
                $sub_value,
                $post_id,
                $sub_input_name,
                $sub_input_id
            );
        }

        echo '</div>';

        echo '</div>';
    }
}
