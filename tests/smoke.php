<?php
// Standalone regression checks using minimal WordPress stubs. Run with PHP 7.4+.
define('ABSPATH', __DIR__);
define('DAY_IN_SECONDS', 86400);
$GLOBALS['saved'] = [];
$GLOBALS['terms'] = [];
function add_action(...$args) {} function add_filter(...$args) {} function add_shortcode(...$args) {}
function taxonomy_exists($name) { return true; }
function get_option($name, $default = false) { return $name === 'mwca_settings' ? $GLOBALS['saved'] : $default; }
function wp_parse_args($args, $defaults) { return array_merge($defaults, $args); }
function wp_json_encode($v) { return json_encode($v); }
function wp_salt($scheme = 'auth') { return 'test-secret'; }
function wp_unslash($v) { return is_string($v) ? stripslashes($v) : $v; }
function absint($v) { return abs((int)$v); } function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($v)); }
function sanitize_text_field($v) { return trim($v); } function __($v, $domain) { return $v; }
function shortcode_atts($pairs, $atts, $name = '') { return array_merge($pairs, array_intersect_key($atts, $pairs)); }
function esc_attr($v) { return htmlspecialchars((string)$v, ENT_QUOTES); } function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }
function esc_url($v) { return esc_attr($v); } function esc_attr_e($v, $domain) { echo esc_attr($v); } function esc_html_e($v, $domain) { echo esc_html($v); }
function get_term_link($t) { return '/category/' . $t->term_id; } function is_wp_error($v) { return false; }
function get_transient($key) { return false; } function set_transient(...$args) {} function check_ajax_referer(...$args) { return true; }
function get_terms($args) { $terms = $GLOBALS['terms']; if (isset($args['parent']) && $args['parent'] !== 0) return []; return array_slice($terms, $args['offset'] ?? 0, $args['number'] ?? null); }
class JsonResponse extends Exception { public $data; public $status; public function __construct($data, $status) { $this->data = $data; $this->status = $status; } }
function wp_send_json_success($data) { throw new JsonResponse($data, 200); }
function wp_send_json_error($data, $status = 400) { throw new JsonResponse($data, $status); }
require __DIR__ . '/../my-woodmart-category-accordion/includes/class-mwca-settings.php';
require __DIR__ . '/../my-woodmart-category-accordion/includes/class-mwca-query.php';
require __DIR__ . '/../my-woodmart-category-accordion/includes/class-mwca-renderer.php';
require __DIR__ . '/../my-woodmart-category-accordion/includes/class-mwca-ajax-handler.php';
function check($test, $message) { if (!$test) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
function request($handler, $method, $post) { $_POST = $post; try { $handler->$method(); } catch (JsonResponse $e) { return $e; } throw new Exception('No response'); }
$options = MWCA_Settings::get_options(); $config = $options; $config['_sig'] = MWCA_Settings::sign_config($options);
$_POST = ['config' => addslashes(json_encode($config))]; check(MWCA_Settings::get_request_options() === $options, 'valid config');
$config['enable_search'] = 0; $_POST = ['config' => addslashes(json_encode($config))]; check(MWCA_Settings::get_request_options() === false, 'tampered config');
$config['enable_search'] = 1; $GLOBALS['saved'] = ['enable_search' => 0]; $_POST = ['config' => addslashes(json_encode($config))]; check(MWCA_Settings::get_request_options() === false, 'stale config');
$GLOBALS['saved'] = [];
for ($i = 1; $i <= 4; ++$i) { $GLOBALS['terms'][] = (object)['term_id' => $i, 'name' => "Term $i", 'count' => 0]; }
$html = MWCA_Renderer::render_accordion(['limit' => 2]); check(strpos($html, 'data-offset="2"') !== false, 'initial offset'); check(strpos($html, 'mwca-load-more-btn') !== false, 'initial more button');
$config = MWCA_Settings::resolve_shortcode_options(['limit' => 2]); $config['_sig'] = MWCA_Settings::sign_config($config);
$handler = new MWCA_Ajax_Handler(); $r = request($handler, 'load_more_categories', ['offset' => 2, 'config' => addslashes(json_encode($config))]);
check($r->status === 200 && $r->data['next_offset'] === 4 && !$r->data['has_more'], 'last page');
$r = request($handler, 'search_categories', ['search' => 'я']); check($r->status === 400, 'one Unicode character rejected');
echo "Smoke checks passed\n";
