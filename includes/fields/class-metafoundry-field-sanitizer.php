<?php
/**
 * MetaFoundry Field Sanitizer.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Field_Sanitizer {

    /**
     * Sanitize a field value.
     *
     * @param array $field Field configuration.
     * @param mixed $value Submitted value.
     * @return mixed
     */
    public static function sanitize( $field, $value ) {

        $type = isset( $field['type'] )
            ? sanitize_key( $field['type'] )
            : 'text';
        
        // Sanitize Group fields.
        if ( 'group' === $type ) {

            $clean_group = array();

            if ( ! is_array( $value ) ) {
                return $clean_group;
            }

            $sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] )
                ? $field['sub_fields']
                : array();

            foreach ( $sub_fields as $sub_field ) {

                if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                    continue;
                }

                $sub_name = sanitize_key( $sub_field['name'] );

                // Ignore the Group submission marker.
                if ( '__mf_group_present' === $sub_name ) {
                    continue;
                }

                $sub_type = sanitize_key( $sub_field['type'] );

                $raw_value = array_key_exists( $sub_name, $value )
                    ? $value[ $sub_name ]
                    : (
                        in_array(
                            $sub_type,
                            array( 'checkbox', 'gallery', 'repeater', 'group' ),
                            true
                        )
                            ? array()
                            : ''
                    );

                $clean_group[ $sub_name ] = self::sanitize(
                    $sub_field,
                    $raw_value
                );
            }

            return $clean_group;
        }

 
        if ( 'repeater' === $type ) {

            $clean_rows = array();

            if ( ! is_array( $value ) ) {
                return $clean_rows;
            }

            $sub_fields = isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] )
                ? $field['sub_fields']
                : array();

            foreach ( $value as $row ) {

                if ( ! is_array( $row ) ) {
                    continue;
                }

                $clean_row = array();

                foreach ( $sub_fields as $sub_field ) {

                    if ( empty( $sub_field['name'] ) || empty( $sub_field['type'] ) ) {
                        continue;
                    }

                    $sub_name = sanitize_key( $sub_field['name'] );

                    $sub_type = sanitize_key( $sub_field['type'] );

                    $raw_value = array_key_exists( $sub_name, $row )
                        ? $row[ $sub_name ]
                        : (
                            in_array(
                                $sub_type,
                                array( 'checkbox', 'gallery', 'repeater', 'group' ),
                                true
                            )
                                ? array()
                                : ''
                        );

                    $clean_row[ $sub_name ] = self::sanitize(
                        $sub_field,
                        $raw_value
                    );
                }

                $clean_rows[] = $clean_row;
            }

            return $clean_rows;
        }

        switch ( $type ) {

            case 'textarea':
            case 'text':
            case 'select':
            case 'radio':

                return is_scalar( $value )
                    ? sanitize_text_field( (string) $value )
                    : '';

            case 'number':

                return is_scalar( $value ) && is_numeric( $value )
                    ? (string) $value
                    : '';

            case 'email':

                return is_scalar( $value )
                    ? sanitize_email( $value )
                    : '';

            case 'url':
            case 'link':

                return is_scalar( $value )
                    ? esc_url_raw( $value )
                    : '';

            case 'wysiwyg':

                return is_scalar( $value )
                    ? wp_kses_post( $value )
                    : '';

            case 'image':

                return absint( $value );

            case 'gallery':

                if ( ! is_array( $value ) ) {
                    return array();
                }

                $gallery_ids = array();

                foreach ( $value as $attachment_id ) {

                    $attachment_id = absint( $attachment_id );

                    if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
                        $gallery_ids[] = $attachment_id;
                    }
                }

                return array_values( array_unique( $gallery_ids ) );

            case 'checkbox':

                if ( ! is_array( $value ) ) {
                    return array();
                }

                return array_map(
                    'sanitize_text_field',
                    array_filter( $value, 'is_scalar' )
                );

            default:

                return is_scalar( $value )
                    ? sanitize_text_field( (string) $value )
                    : '';
        }
    }
}
