<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Ajax_Handler {
    const NONCE_ACTION = 'mwca_ajax_nonce';

    public function __construct() {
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
            wp_send_json_error( [ 'message' => __( 'Invalid accordion settings', 'mwca' ) ], 400 );
        }
        if ( ! $options['enable_load_more'] ) {
            wp_send_json_error( [ 'message' => __( 'Loading more categories is disabled', 'mwca' ) ], 403 );
        }

        $offset = isset( $_POST['offset'] ) ? min( 1000000, absint( wp_unslash( $_POST['offset'] ) ) ) : 0;
        $limit = absint( $options['page_size'] );

        $categories = MWCA_Query::get_top_level_categories( $limit + 1, $offset, [], $options );
        $has_more = count( $categories ) > $limit;
        $categories = array_slice( $categories, 0, $limit );

        $html = '';
        foreach ( $categories as $category ) {
            $html .= MWCA_Renderer::render_category_item( $category, true, false, $options );
        }

        wp_send_json_success( [
            'html' => $html,
            'has_more' => $has_more,
            'next_offset' => $offset + count( $categories ),
        ] );
    }

    public function expand_category() {
        $this->verify_nonce();

        $options = MWCA_Settings::get_request_options();
        if ( false === $options ) {
            wp_send_json_error( [ 'message' => __( 'Invalid accordion settings', 'mwca' ) ], 400 );
        }

        $parent_id = isset( $_POST['parent_id'] ) ? absint( wp_unslash( $_POST['parent_id'] ) ) : 0;
        if ( ! $parent_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid parent ID', 'mwca' ) ], 400 );
        }

        $term = get_term( $parent_id, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) {
            wp_send_json_error( [ 'message' => __( 'Category not found', 'mwca' ) ], 404 );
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
            wp_send_json_error( [ 'message' => __( 'Invalid accordion settings', 'mwca' ) ], 400 );
        }
        if ( ! $options['enable_search'] ) {
            wp_send_json_error( [ 'message' => __( 'Category search is disabled', 'mwca' ) ], 403 );
        }

        $search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        $length = preg_match_all( '/./us', $search, $matches );
        if ( false === $length || $length < 2 || $length > 100 ) {
            wp_send_json_error( [ 'message' => __( 'Search must be between 2 and 100 characters', 'mwca' ) ], 400 );
        }

        $query_args = [
            'taxonomy' => 'product_cat',
            'hide_empty' => (bool) $options['hide_empty'],
            'search' => $search,
            'cache_results' => false,
            'number' => absint( $options['page_size'] ) + 1,
            'offset' => isset( $_POST['offset'] ) ? min( 1000000, absint( wp_unslash( $_POST['offset'] ) ) ) : 0,
            'orderby' => $options['sort_by'],
            'order' => 'ASC',
        ];
        // Do not create persistent transients for arbitrary visitor queries.
        $terms = get_terms( $query_args );
        $results = is_wp_error( $terms ) ? [] : $terms;
        $has_more = count( $results ) > absint( $options['page_size'] );
        $results = array_slice( $results, 0, absint( $options['page_size'] ) );

        $html = '';
        foreach ( $results as $term ) {
            $html .= MWCA_Renderer::render_category_item( $term, false, true, $options );
        }

        wp_send_json_success( [
            'html' => $html,
            'count' => count( $results ),
            'has_more' => $has_more,
            'next_offset' => $query_args['offset'] + count( $results ),
        ] );
    }

    private function verify_nonce() {
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid nonce', 'mwca' ) ], 403 );
        }
    }
}
