<?php
/**
 * Widget: گالری محصول — faithful conversion of the supplied design.
 * Desktop (hsw-d): discount badge + zoom button + main image + thumbnails row.
 * Mobile (hsw-m): discount/authenticity badges + main image + pagination dots.
 * Thumbs/dots carry data-hsw-src and swap .hsw-pgal__img (hsw-product.js).
 *
 * @package HamiShop_Elementor_Widgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class HSW_Widget_Product_Gallery extends HSW_Product_Base {

        /**
         * Widget slug.
         */
        public function get_name() {
                return 'hsw-product-gallery';
        }

        /**
         * Widget label in the Elementor panel.
         */
        public function get_title() {
                return __( 'گالری محصول (HamiShop)', 'hamishop-elementor-widgets' );
        }

        /**
         * Widget icon.
         */
        public function get_icon() {
                return 'eicon-product-images';
        }

        /**
         * Search keywords.
         */
        public function get_keywords() {
                return array( 'gallery', 'گالری', 'تصویر محصول', 'hamishop', 'hamisys' );
        }

        /**
         * Accessible label for a gallery image («تصویر ۱», «تصویر ۲»…).
         *
         * @param int $n One-based image index.
         * @return string
         */
        private function image_label( $n ) {
                /* translators: %s: image number. */
                return sprintf( __( 'تصویر %s', 'hamishop-elementor-widgets' ), HSW_Helpers::fa_num( $n ) );
        }

        /**
         * Register content + style controls.
         */
        protected function register_controls() {
                /* ------------------------- CONTENT ------------------------- */
                $this->start_controls_section(
                        'sec_content',
                        array( 'label' => __( 'تنظیمات', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_CONTENT )
                );

                $this->ctrl_visibility();

                $this->add_control(
                        'show_zoom',
                        array(
                                'label'   => __( 'دکمه زوم (دسکتاپ)', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::SWITCHER,
                                'default' => 'yes',
                        )
                );

                $this->add_control(
                        'show_auth',
                        array(
                                'label'   => __( 'بج اصالت کالا (موبایل)', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::SWITCHER,
                                'default' => 'yes',
                        )
                );

                $this->add_control(
                        'auth_text',
                        array(
                                'label'       => __( 'متن بج اصالت', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::TEXT,
                                'default'     => __( 'اصالت کالا', 'hamishop-elementor-widgets' ),
                                'label_block' => false,
                        )
                );

                $this->add_control(
                        'thumbs_count',
                        array(
                                'label'       => __( 'حداکثر تعداد بندانگشت‌ها (دسکتاپ)', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::NUMBER,
                                'default'     => 0,
                                'min'         => 0,
                                'max'         => 20,
                                'step'        => 1,
                                'description' => __( 'صفر یعنی نمایش همه تصاویر گالری.', 'hamishop-elementor-widgets' ),
                        )
                );

                $this->add_responsive_control(
                        'spacing_bottom',
                        array(
                                'label'      => __( 'فاصله از پایین', 'hamishop-elementor-widgets' ),
                                'type'       => Controls_Manager::SLIDER,
                                'size_units' => array( 'px' ),
                                'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
                                'default'    => array( 'size' => 0, 'unit' => 'px' ),
                                'selectors'  => array( '{{WRAPPER}} .hsw-pgal__card' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
                        )
                );

                $this->end_controls_section();

                /* ------------------------- STYLE ------------------------- */
                $this->start_controls_section(
                        'sec_style',
                        array( 'label' => __( 'استایل', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_STYLE )
                );

                $this->ctrl_box( 'gal', '{{WRAPPER}} .hsw-pgal__card' );

                $this->add_control(
                        'gal_badge_heading',
                        array( 'label' => __( 'بج تخفیف', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'gal_badge_bg',
                        array(
                                'label'     => __( 'رنگ پس‌زمینه', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__badge' => '--hsw-badge-bg: {{VALUE}};' ),
                        )
                );
                $this->add_control(
                        'gal_badge_c',
                        array(
                                'label'     => __( 'رنگ متن', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__badge' => '--hsw-badge-c: {{VALUE}};' ),
                        )
                );

                $this->add_control(
                        'gal_frame_heading',
                        array( 'label' => __( 'قاب تصویر', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'gal_frame_bg',
                        array(
                                'label'     => __( 'پس‌زمینه قاب', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__frame' => 'background-color: {{VALUE}};' ),
                        )
                );

                $this->add_control(
                        'gal_auth_heading',
                        array( 'label' => __( 'بج اصالت (موبایل)', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'gal_auth_bg',
                        array(
                                'label'     => __( 'رنگ پس‌زمینه', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__auth' => '--hsw-auth-bg: {{VALUE}};' ),
                        )
                );
                $this->add_control(
                        'gal_auth_c',
                        array(
                                'label'     => __( 'رنگ متن و آیکون', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__auth' => '--hsw-auth-c: {{VALUE}};' ),
                        )
                );

                $this->add_control(
                        'gal_dots_heading',
                        array( 'label' => __( 'نقاط اسلاید (موبایل)', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'gal_dot_bg',
                        array(
                                'label'     => __( 'رنگ نقطه فعال', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-pgal__dot.is-active' => '--hsw-dot-bg: {{VALUE}};' ),
                        )
                );

                $this->add_control(
                        'gal_thumbs_heading',
                        array( 'label' => __( 'بندانگشت‌ها (دسکتاپ)', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'gal_thumb_size',
                        array(
                                'label'      => __( 'اندازه بندانگشت', 'hamishop-elementor-widgets' ),
                                'type'       => Controls_Manager::SLIDER,
                                'size_units' => array( 'px' ),
                                'range'      => array( 'px' => array( 'min' => 32, 'max' => 160 ) ),
                                'default'    => array( 'size' => 64, 'unit' => 'px' ),
                                'selectors'  => array( '{{WRAPPER}} .hsw-pgal__thumb' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
                        )
                );

                $this->add_control(
                        'gal_zoom_heading',
                        array( 'label' => __( 'دکمه زوم', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->ctrl_icon( 'gal_zoom', '{{WRAPPER}} .hsw-pgal__zoom .hsw-ic' );

                $this->end_controls_section();
        }

        /**
         * Render the gallery: one desktop card (badge, zoom, frame, thumbs)
         * plus mobile-only badges and dots — all inside the same card.
         */
        protected function render() {
                list( $product, $demo ) = $this->product_or_demo();
                $s           = $this->effective_settings();
                $placeholder = HSW_URL . 'assets/img/placeholder.svg';

                // Live front-end outside a single-product context → render nothing (no mock data).
                if ( ! $product && ! $demo ) {
                        return;
                }

                if ( $demo ) {
                        $data     = $this->demo();
                        $images   = isset( $data['gallery'] ) && ! empty( $data['gallery'] ) ? $data['gallery'] : array( $placeholder );
                        $discount = isset( $data['discount'] ) ? (int) $data['discount'] : 0;
                        $up_to    = false;
                        $title    = isset( $data['name'] ) ? $data['name'] : '';
                } else {
                        if ( ! $product ) {
                                return;
                        }
                        $images = array();
                        foreach ( $this->gallery_ids( $product ) as $attachment_id ) {
                                $url = wp_get_attachment_image_url( $attachment_id, 'woocommerce_single' );
                                $images[] = $url ? $url : $placeholder;
                        }
                        if ( empty( $images ) ) {
                                $images = array( $placeholder );
                        }
                        $prices   = $this->display_prices( $product );
                        $badge_d  = HSW_Helpers::discount_badge( $product );
                        $discount = (int) $badge_d['percent'];
                        $up_to    = ! empty( $badge_d['up_to'] );
                        $title    = $product->get_name();
                }

                $show_auth = ( 'yes' === ( $s['show_auth'] ?? 'yes' ) );
                $auth_text = isset( $s['auth_text'] ) && '' !== $s['auth_text'] ? $s['auth_text'] : __( 'اصالت کالا', 'hamishop-elementor-widgets' );

                $limit  = isset( $s['thumbs_count'] ) ? (int) $s['thumbs_count'] : 0;
                $thumbs = ( $limit > 0 ) ? array_slice( $images, 0, $limit ) : $images;

                /*
                 * The thumbnails are 64px boxes by default (the «اندازه بندانگشت»
                 * control), but they were printed as bare <img src> tags: no
                 * srcset, no sizes, so the browser downloaded the 600x600
                 * `woocommerce_single` file — 29.4 KiB for a 95px box, per
                 * Lighthouse on the live product page. Keep the attachment ids
                 * alongside the URLs so the thumbnails can go through core's
                 * srcset builder like every other image in the plugin.
                 */
                $ids       = array();
                $thumb_ids = array();
                if ( ! $demo && $product ) {
                        $ids       = $this->gallery_ids( $product );
                        $thumb_ids = ( $limit > 0 ) ? array_slice( $ids, 0, $limit ) : $ids;
                }
                $first_id = ! empty( $ids[0] ) ? absint( $ids[0] ) : 0;
                $thumb_px = isset( $s['gal_thumb_size']['size'] ) ? max( 32, (int) $s['gal_thumb_size']['size'] ) : 64;
                $badge  = ( ! empty( $up_to ) ? __( 'تا', 'hamishop-elementor-widgets' ) . ' ' : '' ) . HSW_Helpers::fa_num( $discount ) . '٪ ' . __( 'تخفیف', 'hamishop-elementor-widgets' );
                ?>
                <section class="<?php echo esc_attr( $this->root_class( 'pgal' ) ); ?>" data-hsw-images="<?php echo esc_attr( (string) wp_json_encode( array_values( $images ) ) ); ?>">
                        <div class="hsw-pgal__card">
                                <?php if ( $discount > 0 ) : ?>
                                        <span class="hsw-pgal__badge hsw-d"><?php echo esc_html( $badge ); ?></span>
                                <?php endif; ?>

                                <?php if ( 'yes' === ( $s['show_zoom'] ?? 'yes' ) ) : ?>
                                        <button type="button" class="hsw-pgal__zoom" data-hsw-zoom aria-label="<?php esc_attr_e( 'بزرگنمایی تصویر', 'hamishop-elementor-widgets' ); ?>">
                                                <?php echo HSW_Helpers::icon( 'zoom_in' ); ?>
                                        </button>
                                <?php endif; ?>

                                <button type="button" class="hsw-pgal__frame" data-hsw-zoom aria-label="<?php esc_attr_e( 'بزرگ‌نمایی تصویر', 'hamishop-elementor-widgets' ); ?>">
                                        <?php
                                        $main_alt  = $first_id ? trim( (string) get_post_meta( $first_id, '_wp_attachment_image_alt', true ) ) : '';
                                        $main_alt  = '' !== $main_alt ? $main_alt : $title;
                                        $main_html = $first_id ? wp_get_attachment_image(
                                                $first_id,
                                                'woocommerce_single',
                                                false,
                                                array(
                                                        'class'         => 'hsw-pgal__img skip-lazy',
                                                        'data-hsw-main' => $images[0],
                                                        'alt'           => $main_alt,
                                                        'sizes'         => '(max-width: 480px) 170px, 300px',
                                                        'loading'       => 'eager',
                                                        'fetchpriority' => 'high',
                                                        'data-no-lazy'  => '1',
                                                        'decoding'      => 'async',
                                                )
                                        ) : '';
                                        if ( ! $main_html ) {
                                                $main_html = '<img class="hsw-pgal__img skip-lazy" src="' . esc_url( $images[0] ) . '" data-hsw-main="' . esc_url( $images[0] ) . '" alt="' . esc_attr( $main_alt ) . '" width="600" height="600" loading="eager" fetchpriority="high" data-no-lazy="1" decoding="async">';
                                        }
                                        echo $main_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
                                        ?>
                                </button>

                                <?php if ( count( $images ) > 1 ) : ?>
                                        <div class="hsw-pgal__wrap">
                                                <div class="hsw-pgal__thumbs" data-hsw-track>
                                                        <?php foreach ( $thumbs as $i => $url ) : ?>
                                                                <?php
                                                                $tid        = isset( $thumb_ids[ $i ] ) ? absint( $thumb_ids[ $i ] ) : 0;
                                                                $thumb_alt  = $tid ? trim( (string) get_post_meta( $tid, '_wp_attachment_image_alt', true ) ) : '';
                                                                $thumb_alt  = '' !== $thumb_alt ? $thumb_alt : $title;
                                                                $thumb_html = $tid ? wp_get_attachment_image(
                                                                        $tid,
                                                                        'woocommerce_gallery_thumbnail',
                                                                        false,
                                                                        array(
                                                                                'alt'      => $thumb_alt,
                                                                                'sizes'    => $thumb_px . 'px',
                                                                                'loading'  => 'lazy',
                                                                                'decoding' => 'async',
                                                                        )
                                                                ) : '';
                                                                if ( ! $thumb_html ) {
                                                                        $thumb_html = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $thumb_alt ) . '" width="100" height="100" loading="lazy" decoding="async">';
                                                                }
                                                                ?>
                                                                <button type="button" class="hsw-pgal__thumb<?php echo esc_attr( 0 === $i ? ' is-active' : '' ); ?>" data-hsw-src="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $this->image_label( $i + 1 ) ); ?>">
                                                                        <?php echo $thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
                                                                </button>
                                                        <?php endforeach; ?>
                                                </div>
                                                <span class="hsw-pgal__thumbs-fade hsw-pgal__thumbs-fade--left" data-hsw-fade="next" aria-hidden="true"></span>
                                                <span class="hsw-pgal__thumbs-fade hsw-pgal__thumbs-fade--right" data-hsw-fade="prev" aria-hidden="true"></span>
                                                <button type="button" class="hsw-pgal__thumbs-nav hsw-pgal__thumbs-nav--next" data-hsw-nav="next" aria-label="<?php esc_attr_e( 'تصاویر بعدی', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'chevron_left' ); ?></button>
                                                <button type="button" class="hsw-pgal__thumbs-nav hsw-pgal__thumbs-nav--prev" data-hsw-nav="prev" aria-label="<?php esc_attr_e( 'تصاویر قبلی', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'chevron_right' ); ?></button>
                                        </div>
                                <?php endif; ?>

                                <?php if ( $discount > 0 || $show_auth ) : ?>
                                        <div class="hsw-pgal__mbadges hsw-m">
                                                <?php if ( $discount > 0 ) : ?>
                                                        <span class="hsw-pgal__badge"><?php echo esc_html( $badge ); ?></span>
                                                <?php endif; ?>
                                                <?php if ( $show_auth ) : ?>
                                                        <span class="hsw-pgal__auth"><?php echo HSW_Helpers::icon( 'verified', true ); ?><?php echo esc_html( $auth_text ); ?></span>
                                                <?php endif; ?>
                                        </div>
                                <?php endif; ?>

                                <?php
                                /*
                                 * No dot strip: the thumbnail carousel is now visible on
                                 * mobile too, so the dots were a second, redundant control.
                                 */
                                ?>
                        </div>
                </section>
                <?php
        }
}
