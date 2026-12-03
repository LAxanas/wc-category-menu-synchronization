<?php
/**
 * Uninstall cleanup for My WoodMart Category Accordion.
 *
 * Removes plugin options and cached transients when the plugin is
 * deleted from WordPress.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'mwca_settings' );
delete_option( 'mwca_cache_version' );

global $wpdb;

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
