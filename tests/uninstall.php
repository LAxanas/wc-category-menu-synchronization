<?php
// Standalone uninstall regression checks using minimal WordPress stubs.
define( 'WP_UNINSTALL_PLUGIN', true );
$GLOBALS['options'] = [];
$GLOBALS['deleted'] = [];
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function delete_option( $key ) { $GLOBALS['deleted'][] = $key; unset( $GLOBALS['options'][ $key ] ); }
class FakeWpdb {
    public $options = 'wp_options';
    public $queries = [];
    public function esc_like( $s ) { return addcslashes( $s, '_%\\' ); }
    public function prepare( $sql, ...$args ) { return $sql; }
    public function query( $sql ) { $this->queries[] = $sql; }
}
$wpdb = new FakeWpdb();
function verify( $condition, $message ) { if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); } }
$uninstall = __DIR__ . '/../my-woodmart-category-accordion/uninstall.php';
foreach ( [ [], [ 'delete_data_on_uninstall' => 0 ], [ 'delete_data_on_uninstall' => 'yes' ] ] as $settings ) {
    $GLOBALS['options']['mwca_settings'] = $settings;
    include $uninstall;
    verify( [] === $GLOBALS['deleted'] && [] === $wpdb->queries, 'no cleanup without explicit opt-in' );
}
$GLOBALS['options']['mwca_settings'] = [ 'delete_data_on_uninstall' => 1 ];
include $uninstall;
verify( $GLOBALS['deleted'] === [ 'mwca_settings', 'widget_mwca_category_accordion', 'mwca_cache_version' ], 'delete only plugin options' );
verify( count( $wpdb->queries ) === 1, 'delete cached transients' );
echo "Uninstall checks passed\n";
