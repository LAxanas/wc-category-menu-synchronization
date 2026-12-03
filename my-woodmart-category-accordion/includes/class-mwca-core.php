<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Core {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct() {
        // Registered unconditionally: the product_cat taxonomy may not
        // exist yet at this point, so each callback guards itself with
        // taxonomy_exists() (see MWCA_Query and enqueue_assets()).
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'created_product_cat', [ 'MWCA_Query', 'flush_cache' ] );
        add_action( 'edited_product_cat', [ 'MWCA_Query', 'flush_cache' ] );
        add_action( 'delete_product_cat', [ 'MWCA_Query', 'flush_cache' ] );
        add_action( 'clean_term_cache', [ $this, 'flush_product_category_cache' ], 10, 3 );
        add_action( 'widgets_init', [ 'MWCA_Widget', 'register' ] );
        new MWCA_Settings();
        new MWCA_Ajax_Handler();
    }

    public function flush_product_category_cache( $term_ids, $taxonomy, $clean_taxonomy ) {
        if ( 'product_cat' === $taxonomy ) {
            MWCA_Query::flush_cache();
        }
    }

    public function enqueue_assets() {
        if ( ! taxonomy_exists( 'product_cat' ) || is_admin() ) {
            return;
        }

        wp_enqueue_style(
            'mwca-styles',
            MWCA_PLUGIN_URL . 'assets/css/mwca-styles.css',
            [],
            MWCA_VERSION
        );

        wp_enqueue_script(
            'mwca-scripts',
            MWCA_PLUGIN_URL . 'assets/js/mwca-scripts.js',
            [ 'jquery' ],
            MWCA_VERSION,
            true
        );

        wp_localize_script( 'mwca-scripts', 'mwcaData', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( MWCA_Ajax_Handler::NONCE_ACTION ),
            'strings' => [
                'showMore' => __( 'Show more', 'mwca' ),
                'loading' => __( 'Loading...', 'mwca' ),
                'retry' => __( 'Error. Try again', 'mwca' ),
                'noResults' => __( 'No categories found', 'mwca' ),
            ],
        ] );
    }
}
