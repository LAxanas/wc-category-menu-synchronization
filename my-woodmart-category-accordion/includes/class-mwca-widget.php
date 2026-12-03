<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct(
            'mwca_category_accordion',
            __( 'Product Category Accordion (MWCA)', 'mwca' ),
            [
                'description' => __( 'AJAX-loaded WooCommerce product categories.', 'mwca' ),
            ]
        );
    }

    public static function register() {
        register_widget( __CLASS__ );
    }

    public function widget( $args, $instance ) {
        $options = self::get_widget_options( $instance );
        $title = isset( $instance['title'] ) ? sanitize_text_field( $instance['title'] ) : '';
        $title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

        echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ( '' !== $title ) {
            echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        $shortcode_atts = [
            'limit' => $options['page_size'],
            'height' => $options['max_height'],
            'show_count' => $options['show_count'],
            'hide_empty' => $options['hide_empty'],
            'search' => $options['enable_search'],
            'load_more' => $options['enable_load_more'],
            'style' => $options['woodmart_style'],
            'orderby' => $options['sort_by'],
        ];
        echo MWCA_Renderer::render_accordion( $shortcode_atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function form( $instance ) {
        $options = self::get_widget_options( $instance );
        $title = isset( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'mwca' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text"
                   value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'page_size' ) ); ?>"><?php esc_html_e( 'Categories per load', 'mwca' ); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'page_size' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'page_size' ) ); ?>" type="number" min="1" max="50"
                   value="<?php echo esc_attr( $options['page_size'] ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'max_height' ) ); ?>"><?php esc_html_e( 'Maximum height (px)', 'mwca' ); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'max_height' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'max_height' ) ); ?>" type="number" min="100" max="2000"
                   value="<?php echo esc_attr( $options['max_height'] ); ?>">
        </p>
        <?php
        $this->render_checkbox( 'show_count', __( 'Show product counts', 'mwca' ), $options );
        $this->render_checkbox( 'hide_empty', __( 'Hide empty categories', 'mwca' ), $options );
        $this->render_checkbox( 'enable_search', __( 'Enable search', 'mwca' ), $options );
        $this->render_checkbox( 'enable_load_more', __( 'Show “Show more” button', 'mwca' ), $options );
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'woodmart_style' ) ); ?>"><?php esc_html_e( 'WoodMart appearance', 'mwca' ); ?></label>
            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'woodmart_style' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'woodmart_style' ) ); ?>">
                <option value="standard" <?php selected( $options['woodmart_style'], 'standard' ); ?>><?php esc_html_e( 'Standard', 'mwca' ); ?></option>
                <option value="compact" <?php selected( $options['woodmart_style'], 'compact' ); ?>><?php esc_html_e( 'Compact', 'mwca' ); ?></option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'sort_by' ) ); ?>"><?php esc_html_e( 'Category sorting', 'mwca' ); ?></label>
            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'sort_by' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'sort_by' ) ); ?>">
                <option value="name" <?php selected( $options['sort_by'], 'name' ); ?>><?php esc_html_e( 'Alphabetical by name', 'mwca' ); ?></option>
                <option value="slug" <?php selected( $options['sort_by'], 'slug' ); ?>><?php esc_html_e( 'By slug', 'mwca' ); ?></option>
            </select>
        </p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        $new_instance = is_array( $new_instance ) ? $new_instance : [];
        $settings = MWCA_Settings::get_options();
        $input = array_merge( $settings, $new_instance );

        foreach ( [ 'show_count', 'hide_empty', 'enable_search', 'enable_load_more' ] as $key ) {
            $input[ $key ] = isset( $new_instance[ $key ] ) ? 1 : 0;
        }

        $options = MWCA_Settings::sanitize_options( $input );
        $options['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';

        return $options;
    }

    private function render_checkbox( $key, $label, $options ) {
        ?>
        <p>
            <input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( $key ) ); ?>" value="1"
                   <?php checked( $options[ $key ], 1 ); ?>>
            <label for="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>"><?php echo esc_html( $label ); ?></label>
        </p>
        <?php
    }

    private static function get_widget_options( $instance ) {
        $instance = is_array( $instance ) ? $instance : [];
        $settings = MWCA_Settings::get_options();
        $input = array_merge( $settings, $instance );

        if ( ! array_key_exists( 'show_count', $instance ) ) {
            $input['show_count'] = $settings['show_count'];
        }
        if ( ! array_key_exists( 'hide_empty', $instance ) ) {
            $input['hide_empty'] = $settings['hide_empty'];
        }
        if ( ! array_key_exists( 'enable_search', $instance ) ) {
            $input['enable_search'] = $settings['enable_search'];
        }
        if ( ! array_key_exists( 'enable_load_more', $instance ) ) {
            $input['enable_load_more'] = $settings['enable_load_more'];
        }

        return MWCA_Settings::sanitize_options( $input );
    }
}
