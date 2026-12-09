<?php
/**
 * MetaFoundry Template API.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve all configured field values for a post.
 *
 * @param int|null $post_id Post ID.
 * @return array
 */
if ( ! function_exists( 'mf_get_fields' ) ) {

    function mf_get_fields( $post_id = null ) {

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
                '_mf_fields',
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

                $values[ $name ] = get_post_meta(
                    $post_id,
                    '_mf_field_' . $name,
                    true
                );
            }
        }

        return $values;
    }
}
