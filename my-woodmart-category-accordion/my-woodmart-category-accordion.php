<?php
/**
 * Plugin Name: My WoodMart Category Accordion
 * Description: AJAX lazy-loaded WooCommerce product category accordion for large catalogs and WoodMart themes.
 * Version: 1.3.1
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: mwca
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'MWCA_VERSION' ) ) {
    define( 'MWCA_VERSION', '1.3.1' );
}

if ( ! defined( 'MWCA_PLUGIN_FILE' ) ) {
    define( 'MWCA_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'MWCA_PLUGIN_DIR' ) ) {
    define( 'MWCA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'MWCA_PLUGIN_URL' ) ) {
    define( 'MWCA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-query.php';
require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-renderer.php';
require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-ajax-handler.php';
require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-settings.php';
require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-widget.php';
require_once MWCA_PLUGIN_DIR . 'includes/class-mwca-core.php';

add_action( 'init', function () {
    if ( ! class_exists( 'WooCommerce' ) || ! taxonomy_exists( 'product_cat' ) ) {
        return;
    }

    MWCA_Core::instance();
}, 20 );
