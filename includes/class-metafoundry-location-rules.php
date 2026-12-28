<?php
/**
 * MetaFoundry Location Rules Engine.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Location_Rules {

    /**
     * Get all field groups matching a post.
     *
     * @param int $post_id Post ID.
     * @return array
     */
    public static function get_matching_groups( $post_id ) {

        $post = get_post( absint( $post_id ) );

        if ( ! $post ) {
            return array();
        }

        $groups = get_posts(
            array(
                'post_type'      => 'metafoundry_group',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'menu_order',
                'order'          => 'ASC',
            )
        );

        $matching_groups = array();

        foreach ( $groups as $group ) {

            // The admin saves the current rule configuration here.
            $rules = get_post_meta(
                $group->ID,
                '_metafoundry_location_rules',
                true
            );

            // Support field groups saved by the older rules implementation.
            if (
                ! is_array( $rules ) ||
                empty( $rules['groups'] )
            ) {
                $rules = get_post_meta(
                    $group->ID,
                    '_metafoundry_location_rules_rules',
                    true
                );
            }

            // Support the original simple post-type location value.
            if (
                ! is_array( $rules ) ||
                empty( $rules['groups'] )
            ) {
                $legacy_location = get_post_meta(
                    $group->ID,
                    '_metafoundry_location',
                    true
                );

                if ( is_string( $legacy_location ) && '' !== $legacy_location ) {
                    $rules = array(
                        'groups' => array(
                            array(
                                'relation' => 'AND',
                                'rules'    => array(
                                    array(
                                        'param'    => 'post_type',
                                        'operator' => '==',
                                        'value'    => $legacy_location,
                                    ),
                                ),
                            ),
                        ),
                    );
                }
            }

            if ( self::matches( $rules, $post ) ) {
                $matching_groups[] = $group;
            }
        }

        return $matching_groups;
    }

    /**
     * Check whether a location configuration matches a post.
     *
     * Different groups use OR.
     * Rules inside each group use the selected relation.
     *
     * @param array   $configuration Location configuration.
     * @param WP_Post $post          Post object.
     * @return bool
     */
    public static function matches( $configuration, $post ) {

        if (
            ! is_array( $configuration ) ||
            empty( $configuration['groups'] ) ||
            ! is_array( $configuration['groups'] )
        ) {
            return false;
        }

        foreach ( $configuration['groups'] as $group ) {

            if (
                empty( $group['rules'] ) ||
                ! is_array( $group['rules'] )
            ) {
                continue;
            }

            $relation = isset( $group['relation'] )
                ? strtoupper( $group['relation'] )
                : 'AND';

            if ( ! in_array( $relation, array( 'AND', 'OR' ), true ) ) {
                $relation = 'AND';
            }

            $results = array();

            foreach ( $group['rules'] as $rule ) {
                $results[] = self::matches_rule( $rule, $post );
            }

            if ( 'AND' === $relation && ! in_array( false, $results, true ) ) {
                return true;
            }

            if ( 'OR' === $relation && in_array( true, $results, true ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evaluate one location rule.
     *
     * @param array   $rule Location rule.
     * @param WP_Post $post Post object.
     * @return bool
     */
    private static function matches_rule( $rule, $post ) {

        if ( ! is_array( $rule ) ) {
            return false;
        }

        $param = isset( $rule['param'] )
            ? sanitize_key( $rule['param'] )
            : '';

        $operator = isset( $rule['operator'] )
            ? $rule['operator']
            : '==';

        $value = isset( $rule['value'] )
            ? (string) $rule['value']
            : '';

        $actual = '';

        switch ( $param ) {

            case 'post_type':
                $actual = $post->post_type;
                break;

            case 'post_id':
                $actual = (string) $post->ID;
                break;

            case 'page_template':
                $actual = get_page_template_slug( $post->ID );

                // WordPress stores the default template as an empty value.
                if ( '' === $actual ) {
                    $actual = 'default';
                }
                break;

            case 'taxonomy_term':

                $taxonomy = isset( $rule['taxonomy'] )
                    ? sanitize_key( $rule['taxonomy'] )
                    : '';

                if (
                    ! $taxonomy ||
                    ! taxonomy_exists( $taxonomy ) ||
                    ! is_object_in_taxonomy( $post->post_type, $taxonomy )
                ) {
                    return false;
                }

                $terms = wp_get_object_terms(
                    $post->ID,
                    $taxonomy,
                    array( 'fields' => 'ids' )
                );

                if ( is_wp_error( $terms ) ) {
                    return false;
                }

                $matches = in_array(
                    absint( $value ),
                    array_map( 'absint', $terms ),
                    true
                );

                return self::compare_boolean( $matches, $operator );

            default:
                return false;
        }

        return self::compare_values( $actual, $value, $operator );
    }

    /**
     * Compare two values.
     */
    private static function compare_values( $actual, $expected, $operator ) {

        switch ( $operator ) {

            case '==':
                return (string) $actual === (string) $expected;

            case '!=':
                return (string) $actual !== (string) $expected;

            default:
                return false;
        }
    }

    /**
     * Compare a boolean result.
     */
    private static function compare_boolean( $matches, $operator ) {

        if ( '==' === $operator ) {
            return $matches;
        }

        if ( '!=' === $operator ) {
            return ! $matches;
        }

        return false;
    }

    /**
     * Convert legacy location metadata into the new format.
     *
     * @param int $group_id Field group ID.
     * @return array
     */
    public static function migrate_legacy_location( $group_id ) {

        $existing_rules = get_post_meta(
            $group_id,
            '_metafoundry_location_rules_rules',
            true
        );

        if ( ! empty( $existing_rules ) ) {
            return $existing_rules;
        }

        $legacy_location = get_post_meta(
            $group_id,
            '_metafoundry_location_rules',
            true
        );

        if ( ! $legacy_location ) {
            return array();
        }

        $rules = array(
            'groups' => array(
                array(
                    'relation' => 'AND',
                    'rules'    => array(
                        array(
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => sanitize_key( $legacy_location ),
                        ),
                    ),
                ),
            ),
        );

        update_post_meta(
            $group_id,
            '_metafoundry_location_rules_rules',
            $rules
        );

        return $rules;
    }
}
