<?php
/**
 * Uninstall cleanup for My WoodMart Category Accordion.
 *
 * Removes plugin data only if the administrator opted in.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Existing installations retain their data unless cleanup was explicitly enabled.
$settings = get_option( 'mwca_settings', [] );
if ( ! is_array( $settings ) || ! isset( $settings['delete_data_on_uninstall'] ) || '1' !== (string) $settings['delete_data_on_uninstall'] ) {
    return;
}

delete_option( 'mwca_settings' );
delete_option( 'widget_mwca_category_accordion' );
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
