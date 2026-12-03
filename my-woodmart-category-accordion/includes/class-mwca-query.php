<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Query {
    public static function get_top_level_categories( $limit = 20, $offset = 0, $args = [], $settings = null ) {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return [];
        }

        $options = self::get_settings( $settings );
        $limit = max( 1, absint( $limit ) );
        $offset = max( 0, absint( $offset ) );
        $query_args = array_merge( [
            'taxonomy' => 'product_cat',
            'parent' => 0,
            'hide_empty' => (bool) $options['hide_empty'],
            'number' => $limit,
            'offset' => $offset,
            'orderby' => $options['sort_by'],
            'order' => 'ASC',
            'fields' => 'all',
        ], $args );

        $cache_key = self::cache_prefix() . 'top_' . md5( wp_json_encode( $query_args ) );

        // Arbitrary offsets come from public AJAX requests; cache only the
        // initial page to avoid an unbounded number of persistent keys.
        if ( 0 === $offset ) {
            $cached = get_transient( $cache_key );
            if ( false !== $cached ) {
                return $cached;
            }
        }

        $terms = get_terms( $query_args );

        if ( is_wp_error( $terms ) ) {
            $terms = [];
        }

        if ( 0 === $offset ) {
            set_transient( $cache_key, $terms, DAY_IN_SECONDS );
        }

        return $terms;
    }

    public static function get_child_categories( $parent_id, $settings = null ) {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return [];
        }

        $parent_id = absint( $parent_id );

        if ( ! $parent_id ) {
            return [];
        }

        $options = self::get_settings( $settings );
        $query_args = [
            'taxonomy' => 'product_cat',
            'parent' => $parent_id,
            'hide_empty' => (bool) $options['hide_empty'],
            'orderby' => $options['sort_by'],
            'order' => 'ASC',
            'fields' => 'all',
        ];
        $cache_key = self::cache_prefix() . 'children_' . $parent_id . '_' . md5( wp_json_encode( $query_args ) );
        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            return $cached;
        }

        $terms = get_terms( $query_args );

        if ( is_wp_error( $terms ) ) {
            $terms = [];
        }

        set_transient( $cache_key, $terms, DAY_IN_SECONDS );

        return $terms;
    }

    public static function has_children( $term_id, $settings = null ) {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return false;
        }

        $term_id = absint( $term_id );

        if ( ! $term_id ) {
            return false;
        }

        $options = self::get_settings( $settings );
        $cache_key = self::cache_prefix() . 'has_children_' . $term_id . '_' . (int) $options['hide_empty'];
        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            return (bool) $cached;
        }

        $children = get_terms( [
            'taxonomy' => 'product_cat',
            'parent' => $term_id,
            'hide_empty' => (bool) $options['hide_empty'],
            'number' => 1,
            'fields' => 'ids',
        ] );

        $has_children = ! is_wp_error( $children ) && ! empty( $children );
        set_transient( $cache_key, $has_children, DAY_IN_SECONDS );

        return $has_children;
    }

    public static function flush_cache( $term_id = 0 ) {
        global $wpdb;

        update_option( 'mwca_cache_version', absint( get_option( 'mwca_cache_version', 1 ) ) + 1, false );

        $transient_prefix = $wpdb->esc_like( '_transient_mwca_' ) . '%';
        $timeout_prefix = $wpdb->esc_like( '_transient_timeout_mwca_' ) . '%';
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options}
                 WHERE option_name LIKE %s
                    OR option_name LIKE %s",
                $transient_prefix,
                $timeout_prefix
            )
        );
    }

    private static function cache_prefix() {
        return 'mwca_' . absint( get_option( 'mwca_cache_version', 1 ) ) . '_';
    }

    private static function get_settings( $settings ) {
        if ( ! is_array( $settings ) ) {
            return MWCA_Settings::get_options();
        }

        return MWCA_Settings::sanitize_options( array_merge( MWCA_Settings::get_options(), $settings ) );
    }
}
