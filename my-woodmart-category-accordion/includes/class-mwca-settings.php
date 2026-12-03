<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Settings {
    const OPTION_NAME = 'mwca_settings';
    const OPTION_GROUP = 'mwca_settings_group';
    const PAGE_SLUG = 'mwca-settings';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_settings_page' ], 99 );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_filter( 'option_page_capability_' . self::OPTION_GROUP, [ $this, 'settings_capability' ] );
        add_action( 'update_option_' . self::OPTION_NAME, [ 'MWCA_Query', 'flush_cache' ] );
    }

    public function settings_capability( $capability ) {
        return 'manage_woocommerce';
    }

    public static function defaults() {
        return [
            'page_size' => 20,
            'max_height' => 500,
            'show_count' => 1,
            'hide_empty' => 0,
            'enable_search' => 1,
            'enable_load_more' => 1,
            'delete_data_on_uninstall' => 0,
            'woodmart_style' => 'standard',
            'sort_by' => 'name',
        ];
    }

    public static function get_options() {
        $saved = get_option( self::OPTION_NAME, [] );
        if ( ! is_array( $saved ) ) {
            $saved = [];
        }

        return self::sanitize_options( wp_parse_args( $saved, self::defaults() ) );
    }

    public static function resolve_shortcode_options( $atts ) {
        $options = self::get_options();
        $map = [
            'limit' => 'page_size',
            'height' => 'max_height',
            'show_count' => 'show_count',
            'hide_empty' => 'hide_empty',
            'search' => 'enable_search',
            'load_more' => 'enable_load_more',
            'style' => 'woodmart_style',
            'orderby' => 'sort_by',
        ];

        foreach ( $map as $attribute => $option ) {
            if ( ! isset( $atts[ $attribute ] ) ) {
                continue;
            }

            if ( in_array( $option, [ 'show_count', 'hide_empty', 'enable_search', 'enable_load_more' ], true ) ) {
                $options[ $option ] = self::sanitize_boolean( $atts[ $attribute ], $options[ $option ] );
            } else {
                $options[ $option ] = $atts[ $attribute ];
            }
        }

        return self::sanitize_options( $options );
    }

    /**
     * Create a signature for per-instance options rendered into the page.
     *
     * The signature lets AJAX handlers trust options that were generated
     * server-side (shortcode/widget attributes) while rejecting configs
     * tampered with by visitors.
     */
    public static function sign_config( $options ) {
        $options = is_array( $options ) ? $options : [];
        ksort( $options );

        return hash_hmac( 'sha256', wp_json_encode( [ $options, self::get_options() ] ), wp_salt( 'auth' ) );
    }

    public static function get_request_options() {
        if ( ! isset( $_POST['config'] ) ) {
            return self::get_options();
        }

        $json = wp_unslash( $_POST['config'] );
        if ( ! is_string( $json ) || strlen( $json ) > 4096 ) {
            return false;
        }

        $config = json_decode( $json, true );
        if ( ! is_array( $config ) ) {
            return false;
        }

        $signature = isset( $config['_sig'] ) && is_string( $config['_sig'] ) ? $config['_sig'] : '';
        unset( $config['_sig'] );

        // Reject tampering and configurations issued before a settings change.
        if ( '' === $signature || ! hash_equals( self::sign_config( $config ), $signature ) ) {
            return false;
        }

        return self::sanitize_options( array_merge( self::get_options(), $config ) );
    }

    public function add_settings_page() {
        add_menu_page(
            __( 'Category Accordion', 'mwca' ),
            __( 'Category Accordion', 'mwca' ),
            'manage_woocommerce',
            self::PAGE_SLUG,
            [ $this, 'render_settings_page' ],
            'dashicons-list-view',
            56
        );
    }

    public function register_settings() {
        register_setting(
            self::OPTION_GROUP,
            self::OPTION_NAME,
            [
                'type' => 'array',
                'sanitize_callback' => [ __CLASS__, 'sanitize_options' ],
                'default' => self::defaults(),
            ]
        );
    }

    public static function sanitize_options( $input ) {
        $input = is_array( $input ) ? $input : [];
        $defaults = self::defaults();
        $sort_by = isset( $input['sort_by'] ) ? sanitize_key( $input['sort_by'] ) : $defaults['sort_by'];
        $style = isset( $input['woodmart_style'] ) ? sanitize_key( $input['woodmart_style'] ) : $defaults['woodmart_style'];

        return [
            'page_size' => min( 50, max( 1, absint( $input['page_size'] ?? $defaults['page_size'] ) ) ),
            'max_height' => min( 2000, max( 100, absint( $input['max_height'] ?? $defaults['max_height'] ) ) ),
            'show_count' => self::sanitize_boolean( $input['show_count'] ?? 0, 0 ),
            'hide_empty' => self::sanitize_boolean( $input['hide_empty'] ?? 0, 0 ),
            'enable_search' => self::sanitize_boolean( $input['enable_search'] ?? 0, 0 ),
            'enable_load_more' => self::sanitize_boolean( $input['enable_load_more'] ?? 0, 0 ),
            'delete_data_on_uninstall' => self::sanitize_boolean( $input['delete_data_on_uninstall'] ?? 0, 0 ),
            'woodmart_style' => in_array( $style, [ 'standard', 'compact' ], true ) ? $style : $defaults['woodmart_style'],
            'sort_by' => in_array( $sort_by, [ 'name', 'slug' ], true ) ? $sort_by : $defaults['sort_by'],
        ];
    }

    private static function sanitize_boolean( $value, $default ) {
        if ( is_bool( $value ) || is_numeric( $value ) ) {
            return empty( $value ) ? 0 : 1;
        }

        if ( is_string( $value ) ) {
            $value = strtolower( trim( $value ) );
            if ( in_array( $value, [ '1', 'true', 'yes', 'on' ], true ) ) {
                return 1;
            }
            if ( in_array( $value, [ '0', 'false', 'no', 'off' ], true ) ) {
                return 0;
            }
        }

        return $default ? 1 : 0;
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $options = self::get_options();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'WoodMart Category Accordion', 'mwca' ); ?></h1>
            <p><?php esc_html_e( 'Configure the category accordion used by the [mwca_accordion_menu] shortcode.', 'mwca' ); ?></p>

            <form action="options.php" method="post">
                <?php settings_fields( self::OPTION_GROUP ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="mwca-page-size"><?php esc_html_e( 'Categories per load', 'mwca' ); ?></label>
                        </th>
                        <td>
                            <input id="mwca-page-size" type="number" min="1" max="50"
                                   name="<?php echo esc_attr( self::OPTION_NAME ); ?>[page_size]"
                                   value="<?php echo esc_attr( $options['page_size'] ); ?>" class="small-text">
                            <p class="description"><?php esc_html_e( 'Choose from 1 to 50 categories per request.', 'mwca' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mwca-max-height"><?php esc_html_e( 'Maximum menu height (px)', 'mwca' ); ?></label>
                        </th>
                        <td>
                            <input id="mwca-max-height" type="number" min="100" max="2000"
                                   name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_height]"
                                   value="<?php echo esc_attr( $options['max_height'] ); ?>" class="small-text">
                            <p class="description"><?php esc_html_e( 'Choose a value from 100 to 2000 pixels.', 'mwca' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Category display', 'mwca' ); ?></th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_count]"
                                           value="1" <?php checked( $options['show_count'], 1 ); ?>>
                                    <?php esc_html_e( 'Show product counts', 'mwca' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[hide_empty]"
                                           value="1" <?php checked( $options['hide_empty'], 1 ); ?>>
                                    <?php esc_html_e( 'Hide empty categories', 'mwca' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_search]"
                                           value="1" <?php checked( $options['enable_search'], 1 ); ?>>
                                    <?php esc_html_e( 'Enable category search', 'mwca' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_load_more]"
                                           value="1" <?php checked( $options['enable_load_more'], 1 ); ?>>
                                    <?php esc_html_e( 'Show “Show more” button', 'mwca' ); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mwca-style"><?php esc_html_e( 'WoodMart appearance', 'mwca' ); ?></label>
                        </th>
                        <td>
                            <select id="mwca-style" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[woodmart_style]">
                                <option value="standard" <?php selected( $options['woodmart_style'], 'standard' ); ?>>
                                    <?php esc_html_e( 'Standard', 'mwca' ); ?>
                                </option>
                                <option value="compact" <?php selected( $options['woodmart_style'], 'compact' ); ?>>
                                    <?php esc_html_e( 'Compact (for header/sidebar)', 'mwca' ); ?>
                                </option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mwca-sort-by"><?php esc_html_e( 'Category sorting', 'mwca' ); ?></label>
                        </th>
                        <td>
                            <select id="mwca-sort-by" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sort_by]">
                                <option value="name" <?php selected( $options['sort_by'], 'name' ); ?>>
                                    <?php esc_html_e( 'Alphabetical by name', 'mwca' ); ?>
                                </option>
                                <option value="slug" <?php selected( $options['sort_by'], 'slug' ); ?>>
                                    <?php esc_html_e( 'By slug', 'mwca' ); ?>
                                </option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Uninstall', 'mwca' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[delete_data_on_uninstall]"
                                       value="1" <?php checked( $options['delete_data_on_uninstall'], 1 ); ?>>
                                <?php esc_html_e( 'Delete plugin settings, widget settings and cached data when the plugin is deleted', 'mwca' ); ?>
                            </label>
                            <p class="description"><?php esc_html_e( 'Deactivation does not delete data. Product categories and products are never deleted.', 'mwca' ); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <hr>
            <p>
                <strong><?php esc_html_e( 'Shortcode:', 'mwca' ); ?></strong>
                <code>[mwca_accordion_menu]</code>
            </p>
        </div>
        <?php
    }
}
