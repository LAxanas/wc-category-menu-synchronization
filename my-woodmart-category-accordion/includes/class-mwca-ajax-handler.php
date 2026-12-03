<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Ajax_Handler {
    const NONCE_ACTION = 'mwca_ajax_nonce';

    public function __construct() {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return;
        }

        add_action( 'wp_ajax_mwca_load_more', [ $this, 'load_more_categories' ] );
        add_action( 'wp_ajax_nopriv_mwca_load_more', [ $this, 'load_more_categories' ] );

        add_action( 'wp_ajax_mwca_expand', [ $this, 'expand_category' ] );
        add_action( 'wp_ajax_nopriv_mwca_expand', [ $this, 'expand_category' ] );

        add_action( 'wp_ajax_mwca_search', [ $this, 'search_categories' ] );
        add_action( 'wp_ajax_nopriv_mwca_search', [ $this, 'search_categories' ] );
    }

    public function load_more_categories() {
        $this->verify_nonce();

        $options = MWCA_Settings::get_request_options();
        if ( false === $options ) {
            wp_send_json_error( [ 'message' => 'Invalid accordion settings' ], 400 );
        }
        if ( ! $options['enable_load_more'] ) {
            wp_send_json_error( [ 'message' => 'Loading more categories is disabled' ], 403 );
        }

        $offset = isset( $_POST['offset'] ) ? min( 1000000, absint( wp_unslash( $_POST['offset'] ) ) ) : 0;
        $limit = absint( $options['page_size'] );

        $categories = MWCA_Query::get_top_level_categories( $limit, $offset, [], $options );

        $html = '';
        foreach ( $categories as $category ) {
            $html .= MWCA_Renderer::render_category_item( $category, true, false, $options );
        }

        wp_send_json_success( [
            'html' => $html,
            'has_more' => count( $categories ) === $limit,
            'next_offset' => $offset + $limit,
        ] );
    }

    public function expand_category() {
        $this->verify_nonce();

        $options = MWCA_Settings::get_request_options();
        if ( false === $options ) {
            wp_send_json_error( [ 'message' => 'Invalid accordion settings' ], 400 );
        }

        $parent_id = isset( $_POST['parent_id'] ) ? absint( wp_unslash( $_POST['parent_id'] ) ) : 0;
        if ( ! $parent_id ) {
            wp_send_json_error( [ 'message' => 'Invalid parent ID' ], 400 );
        }

        $term = get_term( $parent_id, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) {
            wp_send_json_error( [ 'message' => 'Category not found' ], 404 );
        }

        $children = MWCA_Query::get_child_categories( $parent_id, $options );

        $html = '';
        foreach ( $children as $child ) {
            $html .= MWCA_Renderer::render_category_item( $child, true, false, $options );
        }

        wp_send_json_success( [
            'html' => $html,
            'has_children' => ! empty( $children ),
        ] );
    }

    public function search_categories() {
        $this->verify_nonce();

        $options = MWCA_Settings::get_request_options();
        if ( false === $options ) {
            wp_send_json_error( [ 'message' => 'Invalid accordion settings' ], 400 );
        }
        if ( ! $options['enable_search'] ) {
            wp_send_json_error( [ 'message' => 'Category search is disabled' ], 403 );
        }

        $search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        if ( strlen( $search ) < 2 || strlen( $search ) > 100 ) {
            wp_send_json_error( [ 'message' => 'Search must be between 2 and 100 characters' ], 400 );
        }

        $query_args = [
            'taxonomy' => 'product_cat',
            'hide_empty' => (bool) $options['hide_empty'],
            'search' => $search,
            'number' => absint( $options['page_size'] ),
            'offset' => isset( $_POST['offset'] ) ? min( 1000000, absint( wp_unslash( $_POST['offset'] ) ) ) : 0,
            'orderby' => $options['sort_by'],
            'order' => 'ASC',
        ];
        $cache_version = absint( get_option( 'mwca_cache_version', 1 ) );
        $cache_key = 'mwca_' . $cache_version . '_search_' . md5( wp_json_encode( $query_args ) );
        $results = get_transient( $cache_key );

        if ( false === $results ) {
            $terms = get_terms( $query_args );

            $results = is_wp_error( $terms ) ? [] : $terms;
            set_transient( $cache_key, $results, HOUR_IN_SECONDS );
        }

        $html = '';
        foreach ( $results as $term ) {
            $html .= MWCA_Renderer::render_category_item( $term, false, true, $options );
        }

        wp_send_json_success( [
            'html' => $html,
            'count' => count( $results ),
            'has_more' => count( $results ) === absint( $options['page_size'] ),
            'next_offset' => $query_args['offset'] + count( $results ),
        ] );
    }

    private function verify_nonce() {
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => 'Invalid nonce' ], 403 );
        }
    }
}
