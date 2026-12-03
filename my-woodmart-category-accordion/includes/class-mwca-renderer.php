<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MWCA_Renderer {
    public static function render_accordion( $atts = [] ) {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return '';
        }

        $options = MWCA_Settings::resolve_shortcode_options( $atts );
        $atts = shortcode_atts( [ 'limit' => $options['page_size'] ], $atts, 'mwca_accordion_menu' );

        $limit = min( 50, max( 1, absint( $atts['limit'] ) ) );
        $options['page_size'] = $limit;
        $categories = MWCA_Query::get_top_level_categories( $limit + 1, 0, [], $options );
        $has_more = count( $categories ) > $limit;
        $categories = array_slice( $categories, 0, $limit );
        $config = $options;
        $config['_sig'] = MWCA_Settings::sign_config( $options );
        $container_classes = [ 'mwca-container', 'wd-mwca-container' ];
        if ( 'compact' === $options['woodmart_style'] ) {
            $container_classes[] = 'mwca-compact';
        }

        ob_start();
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $container_classes ) ); ?>"
             data-limit="<?php echo esc_attr( $limit ); ?>"
             data-offset="<?php echo esc_attr( count( $categories ) ); ?>"
             data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
             style="max-height: <?php echo esc_attr( absint( $options['max_height'] ) ); ?>px;">

            <?php if ( $options['enable_search'] ) : ?>
                <div class="mwca-search-wrapper">
                    <input type="text"
                           class="mwca-search-input"
                           placeholder="<?php esc_attr_e( 'Search categories...', 'mwca' ); ?>"
                           aria-label="<?php esc_attr_e( 'Search categories', 'mwca' ); ?>">
                </div>
            <?php endif; ?>

            <ul class="mwca-category-list">
                <?php foreach ( $categories as $category ) : ?>
                    <?php echo self::render_category_item( $category, true, false, $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endforeach; ?>
            </ul>

            <?php if ( $options['enable_search'] ) : ?>
                <button type="button" class="mwca-search-more-btn" style="display: none;">
                    <?php esc_html_e( 'Show more', 'mwca' ); ?>
                </button>
            <?php endif; ?>

            <?php if ( $options['enable_load_more'] && $has_more ) : ?>
                <button type="button" class="mwca-load-more-btn">
                    <?php esc_html_e( 'Show more', 'mwca' ); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    public static function render_category_item( $term, $check_children = false, $is_search = false, $settings = null ) {
        if ( ! $term || ! isset( $term->term_id ) ) {
            return '';
        }

        $options = is_array( $settings )
            ? MWCA_Settings::sanitize_options( array_merge( MWCA_Settings::get_options(), $settings ) )
            : MWCA_Settings::get_options();
        $has_children = false;
        if ( $check_children && ! $is_search ) {
            $has_children = MWCA_Query::has_children( $term->term_id, $options );
        }

        $link = get_term_link( $term );
        if ( is_wp_error( $link ) ) {
            $link = home_url( '/' );
        }

        $count = isset( $term->count ) ? absint( $term->count ) : 0;

        ob_start();
        ?>
        <li class="mwca-item <?php echo $has_children ? 'mwca-has-children' : ''; ?>"
            data-term-id="<?php echo esc_attr( $term->term_id ); ?>">
            <div class="mwca-item-row">
                <?php if ( $has_children ) : ?>
                    <button type="button" class="mwca-toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Expand subcategories', 'mwca' ); ?>">
                        <span class="mwca-icon">+</span>
                    </button>
                <?php else : ?>
                    <span class="mwca-toggle-placeholder" aria-hidden="true"></span>
                <?php endif; ?>

                <a href="<?php echo esc_url( $link ); ?>" class="mwca-link">
                    <?php echo esc_html( $term->name ); ?>
                </a>

                <?php if ( $options['show_count'] ) : ?>
                    <span class="mwca-count">(<?php echo esc_html( $count ); ?>)</span>
                <?php endif; ?>
            </div>

            <?php if ( $has_children ) : ?>
                <ul class="mwca-children" style="display: none;"></ul>
            <?php endif; ?>
        </li>
        <?php

        return ob_get_clean();
    }
}

add_shortcode( 'mwca_accordion_menu', [ 'MWCA_Renderer', 'render_accordion' ] );
