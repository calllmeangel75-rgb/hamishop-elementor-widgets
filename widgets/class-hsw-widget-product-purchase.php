<?php
/**
 * Widget: جعبه خرید و قیمت — faithful conversion of the supplied design.
 * Price block (old row + save chip + main price), quantity stepper,
 * add-to-cart CTA and the assurance rows.
 *
 * JS contract: data-hsw-product (+ data-hsw-max) on the root,
 * data-hsw-old / data-hsw-save / data-hsw-price on the price fields,
 * data-hsw-qty / data-hsw-qval on the stepper, data-hsw-add on the button.
 * Out-of-stock products get the is-oos root class.
 *
 * @package HamiShop_Elementor_Widgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

class HSW_Widget_Product_Purchase extends HSW_Product_Base {

        /**
         * Widget slug.
         */
        public function get_name() {
                return 'hsw-product-purchase';
        }

        /**
         * Widget title.
         */
        public function get_title() {
                return __( 'جعبه خرید و قیمت (HamiShop)', 'hamishop-elementor-widgets' );
        }

        /**
         * Widget icon.
         */
        public function get_icon() {
                return 'eicon-product-add-to-cart';
        }

        /**
         * Widget keywords.
         */
        public function get_keywords() {
                return array( 'purchase', 'add to cart', 'خرید', 'قیمت', 'سبد خرید', 'hamishop', 'hamisys' );
        }

        /**
         * The design's two default assurance rows (stock line follows live status).
         *
         * @param bool $in_stock Whether the product is in stock.
         * @return array
         */
        protected function default_assure_items( $in_stock ) {
                /*
                 * Neutral defaults: a stationery shop, a tool shop and a phone
                 * shop all sell physical goods, so the wording names no city and
                 * no registry programme.
                 */
                $stock_text = $in_stock
                        ? __( 'موجود در انبار - آماده ارسال', 'hamishop-elementor-widgets' )
                        : __( 'فعلاً ناموجود', 'hamishop-elementor-widgets' );
                return array(
                        array(
                                'icon' => 'shield',
                                'text' => __( 'گارانتی اصالت و سلامت کالا', 'hamishop-elementor-widgets' ),
                                'type' => 'shield',
                        ),
                        array(
                                'icon' => 'inventory_2',
                                'text' => $stock_text,
                                'type' => 'stock',
                        ),
                );
        }

        /**
         * Register widget controls.
         */
        protected function register_controls() {
                /* ------------------------- CONTENT ------------------------- */
                $this->start_controls_section(
                        'sec_content',
                        array( 'label' => __( 'تنظیمات', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_CONTENT )
                );

                $this->ctrl_visibility( 'desktop' );

                $this->add_control(
                        'cart_text',
                        array(
                                'label'   => __( 'متن دکمه خرید آنلاین', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::TEXT,
                                'default' => __( 'خرید آنلاین', 'hamishop-elementor-widgets' ),
                        )
                );

                $this->add_control(
                        'buy_mode',
                        array(
                                'label'       => __( 'رفتار خرید', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::SELECT,
                                'default'     => 'stepper',
                                'options'     => array(
                                        'stepper' => __( 'استپر (فعلی) — بعد از افزودن ظاهر می‌شود و سبد را به‌روز می‌کند', 'hamishop-elementor-widgets' ),
                                        'inline'  => __( 'کنار دکمهٔ خرید — تعداد را انتخاب می‌کنید، بدون درخواست', 'hamishop-elementor-widgets' ),
                                ),
                                'description' => __( 'در حالت «کنار دکمهٔ خرید»، + و − همیشه دیده می‌شوند و هیچ درخواستی به سرور نمی‌فرستند؛ تعداد انتخابی فقط وقتی «خرید آنلاین» زده شود به سبد اضافه می‌شود. حالت «استپر» رفتار قبلی است و برای سایت‌های موجود چیزی را عوض نمی‌کند.', 'hamishop-elementor-widgets' ),
                        )
                );

                $this->add_control(
                        'qty_max',
                        array(
                                'label'       => __( 'حداکثر تعداد', 'hamishop-elementor-widgets' ),
                                'description' => __( 'به‌صورت data-hsw-max روی جعبه چاپ می‌شود (موتور JS فعلاً سقف ۹۹ را دارد).', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::NUMBER,
                                'default'     => 99,
                                'min'         => 1,
                                'max'         => 999,
                        )
                );

                $repeater = new Repeater();
                $repeater->add_control(
                        'icon',
                        array(
                                'label'   => __( 'آیکون', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::SELECT,
                                'default' => 'shield',
                                'options' => $this->product_icon_options(),
                        )
                );
                $repeater->add_control(
                        'text',
                        array(
                                'label'       => __( 'متن', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::TEXT,
                                'default'     => '',
                                'label_block' => true,
                        )
                );
                $repeater->add_control(
                        'type',
                        array(
                                'label'   => __( 'نوع خط (رنگ آیکون)', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::SELECT,
                                'default' => 'shield',
                                'options' => array(
                                        'shield' => __( 'سپر (گارانتی)', 'hamishop-elementor-widgets' ),
                                        'stock'  => __( 'موجودی', 'hamishop-elementor-widgets' ),
                                ),
                        )
                );
                /*
                 * A shop with no assurance lines at all should not have to keep an
                 * empty repeater: this switch removes the strip (and its margin)
                 * outright in both the single widget and the full-page composite.
                 */
                $this->add_control(
                        'show_assure',
                        array(
                                'label'        => __( 'نمایش خطوط اطمینان', 'hamishop-elementor-widgets' ),
                                'type'         => Controls_Manager::SWITCHER,
                                'default'      => 'yes',
                                'label_on'     => __( 'نمایش', 'hamishop-elementor-widgets' ),
                                'label_off'    => __( 'حذف کامل', 'hamishop-elementor-widgets' ),
                                'return_value' => 'yes',
                        )
                );

                $this->add_control(
                        'assure_items',
                        array(
                                'label'       => __( 'خطوط اطمینان', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::REPEATER,
                                'fields'      => $repeater->get_controls(),
                                'default'     => $this->default_assure_items( true ),
                                'title_field' => '{{{ text }}}',
                        )
                );

                $this->end_controls_section();

                /* ------------------------- STYLE ------------------------- */
                $this->start_controls_section(
                        'sec_style',
                        array( 'label' => __( 'استایل', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_STYLE )
                );

                $this->ctrl_box( 'pb', '{{WRAPPER}} .hsw-ppurch' );

                $this->add_control(
                        'pp_price_heading',
                        array( 'label' => __( 'قیمت', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->add_control(
                        'pp_price_var',
                        array(
                                'label'     => __( 'رنگ قیمت اصلی', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-ppurch__main' => '--hsw-price-c: {{VALUE}};' ),
                        )
                );
                $this->ctrl_text( 'pp_price', '{{WRAPPER}} .hsw-ppurch__main' );

                $this->add_control(
                        'pp_unit_c',
                        array(
                                'label'     => __( 'رنگ واحد (تومان)', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-ppurch__unit' => '--hsw-unit-c: {{VALUE}};' ),
                        )
                );

                $this->ctrl_text( 'pp_old', '{{WRAPPER}} .hsw-ppurch__old' );

                $this->add_control(
                        'pp_save_var',
                        array(
                                'label'     => __( 'رنگ متن چیپ تخفیف', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-ppurch__save' => '--hsw-save-c: {{VALUE}};' ),
                        )
                );
                $this->add_control(
                        'pp_save_bg',
                        array(
                                'label'     => __( 'پس‌زمینه چیپ تخفیف', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}} .hsw-ppurch__save' => 'background-color: {{VALUE}};' ),
                        )
                );

                $this->add_control(
                        'pp_ctas_heading',
                        array( 'label' => __( 'دکمه‌ها', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                /*
                 * The variable sits on the wrapper, not on the button: the + / -
                 * stepper reads the same value, so "one colour for buy and
                 * stepper" is the default instead of something to keep in sync.
                 */
                $this->add_control(
                        'pp_cart_bgc',
                        array(
                                'label'       => __( 'پس‌زمینه دکمه سبد', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::COLOR,
                                'description' => __( 'خالی = همان رنگ «CTA مراحل خرید» از پالت. اگر رنگ جدا انتخاب کنید، حالت‌های هاور و کلیک هم از همان رنگ ساخته می‌شوند.', 'hamishop-elementor-widgets' ),
                                'selectors'   => array(
                                        '{{WRAPPER}}' => '--hsw-cart-bg: {{VALUE}}; --hsw-cart-bg-hover: color-mix(in srgb, {{VALUE}} 86%, #000); --hsw-cart-bg-active: color-mix(in srgb, {{VALUE}} 74%, #000);',
                                ),
                        )
                );
                $this->add_control(
                        'pp_cart_col',
                        array(
                                'label'     => __( 'رنگ متن دکمه سبد', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( '{{WRAPPER}}' => '--hsw-cart-c: {{VALUE}};' ),
                        )
                );
                $this->add_control(
                        'pp_qty_col',
                        array(
                                'label'       => __( 'رنگ علامت‌های + و −', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::COLOR,
                                'description' => __( 'خالی بگذارید تا همان رنگ دکمهٔ خرید استفاده شود.', 'hamishop-elementor-widgets' ),
                                'selectors'   => array( '{{WRAPPER}} .hsw-ppurch__stepper' => '--hsw-qty-c: {{VALUE}};' ),
                        )
                );
                $this->ctrl_text( 'pp_cart', '{{WRAPPER}} .hsw-ppurch__cart' );
                $this->add_responsive_control(
                        'pp_cart_radius',
                        array(
                                'label'     => __( 'گردی دکمه سبد', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::SLIDER,
                                'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
                                'selectors' => array( '{{WRAPPER}} .hsw-ppurch__cart' => 'border-radius: {{SIZE}}{{UNIT}};' ),
                        )
                );

                $this->add_control(
                        'pp_as_heading',
                        array( 'label' => __( 'خطوط اطمینان', 'hamishop-elementor-widgets' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' )
                );
                $this->ctrl_text( 'pp_as', '{{WRAPPER}} .hsw-ppurch__as' );
                $this->ctrl_icon( 'pp_as_ic', '{{WRAPPER}} .hsw-ppurch__as .hsw-ic' );

                $this->end_controls_section();
        }

        /**
         * Render the purchase box.
         */
        protected function render() {
                list( $product, $demo ) = $this->product_or_demo();
                $s = $this->effective_settings();

                // Live front-end outside a single-product context → render nothing (no mock data).
                if ( ! $product && ! $demo ) {
                        return;
                }

                /*
                 * Grouped and external products have no add-to-cart of their
                 * own: WooCommerce prints a child table for one and an outbound
                 * button for the other. Printing our buy button there produced
                 * a button the cart rejects. Its own template keeps both types
                 * honest without a second implementation.
                 */
                $wc_type = ( ! $demo && $product ) ? $product->get_type() : '';
                if ( in_array( $wc_type, array( 'grouped', 'external' ), true ) && function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
                        echo '<div class="hsw-ppurch hsw-ppurch--wc">';
                        woocommerce_template_single_add_to_cart();
                        echo '</div>';
                        return;
                }

                $cfp = ( ! $demo && $product ) ? HSW_Helpers::is_call_for_price( $product ) : false;

                if ( $demo ) {
                        $d        = $this->demo();
                        $pid      = 0;
                        $sale     = $d['sale'];
                        $regular  = $d['regular'];
                        $save     = $d['save'];
                        $discount = isset( $d['discount'] ) ? (int) $d['discount'] : 0;
                        $in_stock = ! empty( $d['in_stock'] );
                } else {
                        $p        = $this->display_prices( $product );
                        $pid      = $product->get_id();
                        $sale     = HSW_Helpers::price_num( $p['sale'] );
                        $regular  = HSW_Helpers::price_num( $p['regular'] );
                        $save     = HSW_Helpers::price_num( $p['regular'] - $p['sale'] );
                        $discount = (int) $p['discount'];
                        $in_stock = $product->is_in_stock();
                }

                /* Old price + save chip are hidden when there is no discount (JS parity). */
                $has_discount = ( $discount > 0 );
                $hide_attr    = $has_discount ? '' : ' style="display:none"';

                /*
                 * A simple product with a visible colour/size attribute needs an
                 * answer before it can go to the cart: the warehouse cannot ship
                 * "any colour". The button therefore starts locked and the JS
                 * unlocks it once every picker group has a value.
                 */
                $is_oos     = ( ! $demo && ! $in_stock && ! $cfp );
                $need_picks = ( ! $demo && $product && ! $cfp && ! $is_oos ) ? $this->pickable_attributes( $product ) : array();
                $lock_attr  = '';
                $lock_class = '';
                if ( $is_oos ) {
                        $lock_attr = ' disabled aria-disabled="true"';
                } elseif ( $need_picks ) {
                        $lock_class = ' is-locked';
                        $lock_attr  = ' aria-disabled="true" data-hsw-need-attr="' . esc_attr( $need_picks[0]['label'] ) . '"';
                }

                $cart_text = ( isset( $s['cart_text'] ) && '' !== trim( (string) $s['cart_text'] ) ) ? $s['cart_text'] : __( 'خرید آنلاین', 'hamishop-elementor-widgets' );
                $qty_max   = isset( $s['qty_max'] ) ? max( 1, (int) $s['qty_max'] ) : 99;

                /*
                 * «کنار دکمهٔ خرید»: the stepper is a quantity picker, not a cart
                 * editor. It is always visible, it never sends a request, and the
                 * chosen number is what the buy button adds.
                 */
                $buy_inline = ( isset( $s['buy_mode'] ) && 'inline' === $s['buy_mode'] );

                /*
                 * Assurance rows: repeater (type stock follows live stock status).
                 * A saved empty repeater means «no rows», not «use the design
                 * defaults» — otherwise the two sample lines could never be
                 * removed, only reworded.
                 */
                $assure   = array();
                $has_rows = isset( $s['assure_items'] ) && is_array( $s['assure_items'] );
                $raw      = $has_rows ? $s['assure_items'] : array();
                foreach ( $raw as $item ) {
                        $type = ( isset( $item['type'] ) && 'stock' === $item['type'] ) ? 'stock' : 'shield';
                        $icon = isset( $item['icon'] ) ? $item['icon'] : ( 'stock' === $type ? 'inventory_2' : 'shield' );
                        $text = isset( $item['text'] ) ? $item['text'] : '';
                        if ( 'stock' === $type && ! $in_stock ) {
                                $text = __( 'فعلاً ناموجود', 'hamishop-elementor-widgets' );
                        }
                        if ( '' === trim( (string) $text ) ) {
                                continue;
                        }
                        $assure[] = array( 'icon' => $icon, 'text' => $text, 'type' => $type );
                }
                if ( empty( $assure ) && ! $has_rows ) {
                        $assure = $this->default_assure_items( $in_stock );
                }

                /*
                 * Is this product already in the cart? The stepper is an
                 * "in cart" control: before the first add it must not be shown
                 * (the customer would see + 1 − next to a «خرید آنلاین» button
                 * and could not tell what it does).
                 */
                $hsw_remove  = '';
                $in_cart_qty = 0;
                if ( ! $demo && function_exists( 'WC' ) && WC()->cart ) {
                        foreach ( WC()->cart->get_cart() as $hsw_key => $hsw_item ) {
                                if ( (int) $hsw_item['product_id'] === (int) $pid || (int) $hsw_item['variation_id'] === (int) $pid ) {
                                        $hsw_remove  = wc_get_cart_remove_url( $hsw_key );
                                        $in_cart_qty = (int) $hsw_item['quantity'];
                                        break;
                                }
                        }
                }
                /* An "add N" control starts at 1; a cart editor shows the cart. */
                $stepper_qty = $buy_inline ? 1 : max( 1, $in_cart_qty );

                $root_extra = ( $in_stock || $cfp ) ? '' : 'is-oos';
                if ( $cfp ) {
                        $root_extra .= ' hsw-ppurch--cfp';
                }
                if ( $buy_inline ) {
                        $root_extra .= ' hsw-ppurch--buy-inline';
                }
                if ( 0 === $in_cart_qty ) {
                        $root_extra .= ' is-not-in-cart';
                }
                ?>
                <div class="<?php echo esc_attr( $this->root_class( 'ppurch', $root_extra ) ); ?>" data-hsw-product="<?php echo esc_attr( $pid ); ?>" data-hsw-max="<?php echo esc_attr( $qty_max ); ?>" data-hsw-in-cart="<?php echo esc_attr( $in_cart_qty ); ?>"<?php echo $cfp ? ' data-hsw-cfp="1"' : ''; ?>>
                        <?php if ( $cfp ) : ?>
                                <div class="hsw-ppurch__top hsw-ppurch__top--cfp">
                                        <div class="hsw-ppurch__cfp">
                                                <span class="hsw-ppurch__cfp-kicker"><?php esc_html_e( 'قیمت', 'hamishop-elementor-widgets' ); ?></span>
                                                <?php echo HSW_Helpers::cfp_inline_html( $product, false, 'hsw-ppurch__cfp-value' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
                                        </div>
                                </div>
                        <?php else : ?>
                                <div class="hsw-ppurch__top">
                                        <div>
                                                <?php
                                                /*
                                                 * The discount sits in a red pill above the price;
                                                 * the struck regular price lines up next to the
                                                 * current one, exactly like the reference.
                                                 */
                                                ?>
                                                <div class="hsw-ppurch__save" data-hsw-save<?php echo $hide_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $save ); ?> <?php esc_html_e( 'تومان تخفیف', 'hamishop-elementor-widgets' ); ?></div>
                                                <div class="hsw-ppurch__row">
                                                        <span class="hsw-ppurch__main" data-hsw-price><?php echo esc_html( $sale ); ?></span>
                                                        <span class="hsw-ppurch__unit"><?php esc_html_e( 'تومان', 'hamishop-elementor-widgets' ); ?></span>
                                                        <span class="hsw-ppurch__old" data-hsw-old<?php echo $hide_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $regular ); ?></span>
                                                </div>
                                        </div>
                                </div>
                        <?php endif; ?>
                        <div class="hsw-ppurch__ctas">
                                <?php if ( $cfp ) : ?>
                                        <?php echo HSW_Helpers::cfp_action_html( $product, 'hsw-ppurch__cart hsw-ppurch__cart--cfp', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
                                <?php else : ?>
                                        <?php
                                        /*
                                         * Mobile shows the same row as the cart: plus, value,
                                         * then minus — or the bin once the value is 1.
                                         */
                                        ?>
                                        <div class="hsw-ppurch__qty hsw-ppurch__qty--inline">
                                                <div class="hsw-ppurch__stepper<?php echo $stepper_qty <= 1 ? ' is-min' : ''; ?>">
                                                        <button type="button" class="hsw-ppurch__qbtn" data-hsw-qty="1" aria-label="<?php esc_attr_e( 'افزایش تعداد', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'add' ); ?></button>
                                                        <?php
                                                        /*
                                                         * A real field, not a span: the stepper used to be the only way to
                                                         * change the quantity, so typing a number did nothing.
                                                         */
                                                        ?>
                                                        <input type="text" class="hsw-ppurch__qval" data-hsw-qval inputmode="numeric" autocomplete="off" value="<?php echo esc_attr( HSW_Helpers::fa_num( $stepper_qty ) ); ?>" aria-label="<?php esc_attr_e( 'تعداد', 'hamishop-elementor-widgets' ); ?>">
                                                        <button type="button" class="hsw-ppurch__qbtn hsw-ppurch__qbtn--minus" data-hsw-qty="-1" aria-label="<?php esc_attr_e( 'کاهش تعداد', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'remove' ); ?></button>
                                                        <?php if ( ! $buy_inline ) : ?>
                                                                <?php /* The bin is a cart action; an "add N" stepper has nothing to remove. */ ?>
                                                                <button type="button" class="hsw-ppurch__qbtn hsw-ppurch__qbtn--del" data-hsw-del="<?php echo esc_url( $hsw_remove ); ?>" aria-label="<?php esc_attr_e( 'حذف از سبد خرید', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'delete' ); ?></button>
                                                        <?php endif; ?>
                                                </div>
                                        </div>
                                        <button type="button" class="hsw-ppurch__cart<?php echo esc_attr( $lock_class ); ?>" data-hsw-add<?php echo $lock_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr above. ?>>
                                                <?php /* Icon after the label: in RTL it lands on the left edge, like the reference. */ ?>
                                                <span><?php echo esc_html( $cart_text ); ?></span>
                                                <?php echo HSW_Helpers::icon( 'shopping_cart' ); ?>
                                        </button>
                                <?php endif; ?>
                        </div>
                        <?php
                        /*
                         * The button is disabled while the chosen combination is out
                         * of stock. A disabled button that says nothing is the support
                         * ticket this line removes; JS shows it with the selected
                         * variation's stock state and the click still answers.
                         */
                        ?>
                        <p class="hsw-ppurch__oos" data-hsw-oos<?php echo $is_oos ? '' : ' hidden'; ?>><?php esc_html_e( 'این محصول در حال حاضر موجود نیست.', 'hamishop-elementor-widgets' ); ?></p>
                        <?php if ( 'yes' === ( $s['show_assure'] ?? 'yes' ) ) : ?>
                        <div class="hsw-ppurch__assure">
                                <?php foreach ( $assure as $item ) : ?>
                                        <div class="hsw-ppurch__as hsw-ppurch__as--<?php echo esc_attr( $item['type'] ); ?>">
                                                <?php echo HSW_Helpers::icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                                <span><?php echo esc_html( $item['text'] ); ?></span>
                                        </div>
                                <?php endforeach; ?>
                        </div>
                <?php endif; ?>
                </div>
                <?php
        }
}
