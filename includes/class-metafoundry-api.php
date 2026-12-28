<?php
/**
 * MetaFoundry Template API.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

/**
 * Format an image attachment according to its configured return format.
 *
 * @param int    $value         Attachment ID.
 * @param string $return_format Return format: id, url, or array.
 * @return mixed
 */
if ( ! function_exists( 'metafoundry_format_image_value' ) ) {

    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public API function retained for backward compatibility.
    function metafoundry_format_image_value( $value, $return_format = 'id' ) {

        $attachment_id = absint( $value );

        if (
            ! $attachment_id ||
            'attachment' !== get_post_type( $attachment_id )
        ) {
            return false;
        }

        // Return attachment ID.
        if ( 'id' === $return_format ) {
            return $attachment_id;
        }

        $image_url = wp_get_attachment_image_url(
            $attachment_id,
            'full'
        );

        if ( ! $image_url ) {
            return false;
        }

        // Return image URL.
        if ( 'url' === $return_format ) {
            return $image_url;
        }

        // Return image array.
        if ( 'array' === $return_format ) {

            $attachment = get_post( $attachment_id );
            $metadata   = wp_get_attachment_metadata( $attachment_id );

            return array(
                'id'          => $attachment_id,
                'url'         => $image_url,
                'alt'         => get_post_meta(
                    $attachment_id,
                    '_wp_attachment_image_alt',
                    true
                ),
                'title'       => $attachment->post_title,
                'caption'     => $attachment->post_excerpt,
                'description' => $attachment->post_content,
                'width'       => isset( $metadata['width'] )
                    ? absint( $metadata['width'] )
                    : 0,
                'height'      => isset( $metadata['height'] )
                    ? absint( $metadata['height'] )
                    : 0,
                'mime_type'   => get_post_mime_type( $attachment_id ),
            );
        }

        return $attachment_id;
    }
}

/**
 * Format a field value using its field definition.
 *
 * Supports image fields and nested repeater definitions.
 *
 * @param array $field Field definition.
 * @param mixed $value Stored field value.
 * @return mixed
 */
if ( ! function_exists( 'metafoundry_format_field_value' ) ) {

    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public API function retained for backward compatibility.
    function metafoundry_format_field_value( $field, $value, $return_format = '' ) {

        if ( ! is_array( $field ) || ! isset( $field['type'] ) ) {
            return $value;
        }

        $field_type = sanitize_key( $field['type'] );

        if ( ! in_array( $return_format, array( 'id', 'url', 'array' ), true ) ) {
            $return_format = isset( $field['return_format'] )
                ? sanitize_key( $field['return_format'] )
                : 'id';
        }

        if ( ! in_array( $return_format, array( 'id', 'url', 'array' ), true ) ) {
            $return_format = 'id';
        }

        // Format image fields.
        if ( 'image' === $field_type ) {
            return metafoundry_format_image_value( $value, $return_format );
        }

        // Format gallery fields as a list of image values.
        if ( 'gallery' === $field_type ) {

            if ( ! is_array( $value ) ) {
                return array();
            }

            $formatted_gallery = array();

            foreach ( $value as $attachment_id ) {

                $formatted_value = metafoundry_format_image_value(
                    $attachment_id,
                    $return_format
                );

                if ( false !== $formatted_value ) {
                    $formatted_gallery[] = $formatted_value;
                }
            }

            return $formatted_gallery;
        }

        // Format nested fields inside Group values.
        if (
            'group' === $field_type &&
            is_array( $value ) &&
            ! empty( $field['sub_fields'] ) &&
            is_array( $field['sub_fields'] )
        ) {

            foreach ( $field['sub_fields'] as $sub_field ) {

                if ( empty( $sub_field['name'] ) ) {
                    continue;
                }

                $sub_name = sanitize_key( $sub_field['name'] );

                if ( array_key_exists( $sub_name, $value ) ) {
                    $value[ $sub_name ] = metafoundry_format_field_value(
                        $sub_field,
                        $value[ $sub_name ],
                        ''
                    );
                }
            }
        }

        // Format image and nested fields inside repeater rows.
        if (
            in_array( $field_type, array( 'repeater', 'flexible_content' ), true ) &&
            is_array( $value ) &&
            (
                (
                    'repeater' === $field_type &&
                    ! empty( $field['sub_fields'] ) &&
                    is_array( $field['sub_fields'] )
                ) || (
                    'flexible_content' === $field_type &&
                    ! empty( $field['layouts'] ) &&
                    is_array( $field['layouts'] )
                )
            )
        ) {

            foreach ( $value as $row_index => $row ) {

                if ( ! is_array( $row ) ) {
                    continue;
                }

                $sub_fields = $field['sub_fields'] ?? array();
                $layout_name = '';
                $row_values  = $row;

                if ( 'flexible_content' === $field_type ) {
                    $layout_name = sanitize_key( $row['acf_fc_layout'] ?? '' );

                    foreach ( $field['layouts'] as $layout ) {
                        if ( is_array( $layout ) && $layout_name === sanitize_key( $layout['name'] ?? '' ) ) {
                            $sub_fields = $layout['sub_fields'] ?? array();
                            break;
                        }
                    }

                    $row_values = isset( $row[ $layout_name ] ) && is_array( $row[ $layout_name ] )
                        ? $row[ $layout_name ]
                        : array();
                } else {
                    $row_values = $row;
                }

                foreach ( $sub_fields as $sub_field ) {

                    if ( empty( $sub_field['name'] ) ) {
                        continue;
                    }

                    $sub_name = sanitize_key( $sub_field['name'] );

                    if ( array_key_exists( $sub_name, $row_values ) ) {

                        $formatted_value = metafoundry_format_field_value(
                            $sub_field,
                            $row_values[ $sub_name ],
                            ''
                        );

                        if ( 'flexible_content' === $field_type ) {
                            $value[ $row_index ][ $layout_name ][ $sub_name ] = $formatted_value;
                        } else {
                            $value[ $row_index ][ $sub_name ] = $formatted_value;
                        }
                    }
                }
            }
        }

        return $value;
    }
}

/**
 * Retrieve all configured field values for a post.
 *
 * @param int|null $post_id Post ID.
 * @param array    $options Optional return-format overrides.
 * @return array
 */
if ( ! function_exists( 'metafoundry_get_fields' ) ) {

    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public API function retained for backward compatibility.
    function metafoundry_get_fields( $post_id = null, $options = array() ) {

        if ( null === $post_id ) {
            $post_id = get_the_ID();
        }

        $post_id = absint( $post_id );

        if ( ! $post_id ) {
            return array();
        }

        if ( ! class_exists( 'MetaFoundry_Location_Rules' ) ) {
            return array();
        }

        $groups = MetaFoundry_Location_Rules::get_matching_groups(
            $post_id
        );

        if ( empty( $groups ) ) {
            return array();
        }

        $values = array();

        foreach ( $groups as $group ) {

            $fields = get_post_meta(
                $group->ID,
                '_metafoundry_fields',
                true
            );

            if ( ! is_array( $fields ) || empty( $fields ) ) {
                continue;
            }

            foreach ( $fields as $field ) {

                if ( empty( $field['name'] ) ) {
                    continue;
                }

                $name = sanitize_key( $field['name'] );

                $raw_value = get_post_meta(
                    $post_id,
                    '_metafoundry_field_' . $name,
                    true
                );

                $return_format = isset( $options['return_format'] )
                    ? sanitize_key( $options['return_format'] )
                    : '';

                $values[ $name ] = metafoundry_format_field_value(
                    $field,
                    $raw_value,
                    $return_format
                );
            }
        }

        return $values;
    }
}

/**
 * Retrieve one configured field value.
 *
 * @param string   $field_name Field name.
 * @param int|null $post_id    Post ID.
 * @param array    $options    Optional return-format overrides.
 * @return mixed
 */
if ( ! function_exists( 'metafoundry_get_field' ) ) {

    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public API function retained for backward compatibility.
    function metafoundry_get_field( $field_name, $post_id = null, $options = array() ) {

        $fields = metafoundry_get_fields( $post_id, $options );

        $field_name = sanitize_key( $field_name );

        return array_key_exists( $field_name, $fields )
            ? $fields[ $field_name ]
            : false;
    }
}
