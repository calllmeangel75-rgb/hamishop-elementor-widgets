<?php
/**
 * Widget: Archive guide — faithful conversion of the supplied design.
 * Desktop: bottom white box with help icon + Q/A card grid (repeater).
 * Mobile: «راهنما» modal (opened from the header widget via
 * data-hsw-open="hsw-guide"): intro + blue tip + accept button.
 *
 * @package HamiShop_Elementor_Widgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

class HSW_Widget_Archive_Guide extends HSW_Archive_Base {

        public function get_name() {
                return 'hsw-archive-guide';
        }

        public function get_title() {
                return __( 'راهنما و سوالات متداول آرشیو (HamiShop)', 'hamishop-elementor-widgets' );
        }

        public function get_icon() {
                return 'eicon-faq';
        }

        public function get_keywords() {
                return array( 'faq', 'guide', 'راهنما', 'سوالات', 'آرشیو', 'hamishop' );
        }

        protected function register_controls() {
                /* ------------------------- CONTENT ------------------------- */
                $this->start_controls_section(
                        'sec_content',
                        array( 'label' => __( 'تنظیمات', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_CONTENT )
                );

                $this->ctrl_visibility();

                $this->add_control(
                        'g_title',
                        array(
                                'label'       => __( 'عنوان بخش', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::TEXT,
                                'default'     => __( 'راهنمای خرید و سوالات متداول {name}', 'hamishop-elementor-widgets' ),
                                'description' => __( '{name} با نام دسته‌بندی جایگزین می‌شود.', 'hamishop-elementor-widgets' ),
                        )
                );

                $repeater = new Repeater();
                $repeater->add_control(
                        'q',
                        array(
                                'label'       => __( 'سوال', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::TEXT,
                                'label_block' => true,
                        )
                );
                $repeater->add_control(
                        'a',
                        array(
                                'label'       => __( 'پاسخ', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::TEXTAREA,
                                'label_block' => true,
                        )
                );
                $this->add_control(
                        'faqs',
                        array(
                                'label'       => __( 'سوال و پاسخ‌ها', 'hamishop-elementor-widgets' ),
                                'type'        => Controls_Manager::REPEATER,
                                'fields'      => $repeater->get_controls(),
                                'title_field' => '{{{ q }}}',
                                'default'     => array(
                                        array(
                                                'q' => __( 'هزینه ارسال چقدر است و چند روزه به دستم می‌رسد؟', 'hamishop-elementor-widgets' ),
                                                'a' => __( 'هزینه و زمان ارسال براساس آدرس شما در مرحله پرداخت شفاف نمایش داده می‌شود. سفارش‌های دارای نشان «ارسال فوری» همان روز و سایر سفارش‌ها حداکثر طی ۱ تا ۳ روز کاری تحویل می‌شوند.', 'hamishop-elementor-widgets' ),
                                        ),
                                        array(
                                                'q' => __( 'اصالت و گارانتی کالاها چگونه تضمین می‌شود؟', 'hamishop-elementor-widgets' ),
                                                'a' => __( 'همه کالاها با فاکتور رسمی و ضمانت اصالت عرضه می‌شوند. مدت و نوع گارانتی در جدول مشخصات هر محصول درج شده است.', 'hamishop-elementor-widgets' ),
                                        ),
                                        array(
                                                'q' => __( 'شرایط مرجوعی و تعویض کالا چیست؟', 'hamishop-elementor-widgets' ),
                                                'a' => __( 'تا ۷ روز پس از تحویل، در صورت سالم بودن بسته‌بندی و کالا، امکان مرجوعی یا تعویض وجود دارد؛ کافی است از بخش سفارش‌های حساب کاربری درخواست خود را ثبت کنید.', 'hamishop-elementor-widgets' ),
                                        ),
                                ),
                        )
                );

                $this->add_control(
                        'm_intro',
                        array(
                                'label'   => __( 'متن مودال راهنما (موبایل)', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::TEXTAREA,
                                'default' => __( 'آرشیو رسمی محصولات ووکامرس. کلیه کالاها با تضمین اصالت فیزیکی، مهلت تست ۷ روزه و رجیستری معتبر ارائه می‌شوند.', 'hamishop-elementor-widgets' ),
                                'separator' => 'before',
                        )
                );

                $this->add_control(
                        'm_tip',
                        array(
                                'label'   => __( 'نکته آبی مودال', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::TEXTAREA,
                                'default' => __( 'نکته انتخاب کالا: پیش از خرید، مشخصات، گارانتی و شرایط ارسال محصول را با نیاز خود مقایسه کنید.', 'hamishop-elementor-widgets' ),
                        )
                );

                $this->add_control(
                        'faq_schema',
                        array(
                                'label'     => __( 'اسکیمای سوالات متداول (FAQ JSON-LD)', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::SWITCHER,
                                'default'   => 'yes',
                                'separator' => 'before',
                                'description' => __( 'برای گوگل، سوال و پاسخ‌های همین بخش را به‌صورت داده ساخت‌یافته اضافه می‌کند.', 'hamishop-elementor-widgets' ),
                        )
                );

                $this->end_controls_section();

                /* ------------------------- STYLE ------------------------- */
                $this->start_controls_section(
                        'sec_style',
                        array( 'label' => __( 'استایل', 'hamishop-elementor-widgets' ), 'tab' => Controls_Manager::TAB_STYLE )
                );

                $this->a_box( 'gd', '{{WRAPPER}} .hsw-agd__box' );
                $this->a_text( 'gd_t', '{{WRAPPER}} .hsw-agd__title', array( 'default' => 16 ) );
                $this->a_color( 'gd_ic', __( 'رنگ آیکون', 'hamishop-elementor-widgets' ), '{{WRAPPER}} .hsw-agd__title .hsw-ic, {{WRAPPER}} .hsw-agd__gbtn' );
                $this->a_color( 'gd_qbg', __( 'پس‌زمینه کارت سوال', 'hamishop-elementor-widgets' ), '{{WRAPPER}} .hsw-agd__item', 'background-color' );
                $this->a_color( 'gd_qt', __( 'متن سوال', 'hamishop-elementor-widgets' ), '{{WRAPPER}} .hsw-agd__q' );
                $this->a_color( 'gd_qa', __( 'متن پاسخ', 'hamishop-elementor-widgets' ), '{{WRAPPER}} .hsw-agd__a' );
                $this->a_color( 'gd_tipbg', __( 'پس‌زمینه نکته (موبایل)', 'hamishop-elementor-widgets' ), '{{WRAPPER}} .hsw-agd__tip', 'background-color' );

                $this->end_controls_section();
        }

        protected function render() {
                /* Avoid duplicating FAQ content & FAQPage schema on /page/2/+ archives. */
                if ( ! $this->is_demo() && function_exists( 'is_paged' ) && is_paged() ) {
                        return;
                }

                $s = $this->effective_settings();

                $fmt   = $this->opt( 'g_title', __( 'راهنمای خرید و سوالات متداول {name}', 'hamishop-elementor-widgets' ) );
                $name  = $this->archive_name();
                $title = str_replace( '{name}', $name, $fmt );

                $faqs = ( isset( $s['faqs'] ) && is_array( $s['faqs'] ) ) ? $s['faqs'] : array();
                $rows = array();
                foreach ( $faqs as $faq ) {
                        $q = isset( $faq['q'] ) ? trim( (string) $faq['q'] ) : '';
                        $a = isset( $faq['a'] ) ? trim( (string) $faq['a'] ) : '';
                        if ( '' === $q && '' === $a ) {
                                continue;
                        }
                        $rows[] = array( 'q' => $q, 'a' => $a );
                }

                $intro = isset( $s['m_intro'] ) ? wp_strip_all_tags( $s['m_intro'] ) : '';
                $tip   = isset( $s['m_tip'] ) ? wp_strip_all_tags( $s['m_tip'] ) : '';

                $schema = ( ! isset( $s['faq_schema'] ) || 'yes' === $s['faq_schema'] ) && ! $this->is_demo() && ! empty( $rows );
                ?>
                <div class="<?php echo esc_attr( $this->root_class( 'agd' ) ); ?>">

                        <!-- =================== DESKTOP FAQ BOX =================== -->
                        <section class="hsw-agd__box hsw-d">
                                <h3 class="hsw-agd__title"><?php echo HSW_Helpers::icon( 'help' ); ?><?php echo esc_html( $title ); ?></h3>
                                <div class="hsw-agd__grid">
                                        <?php foreach ( $rows as $row ) : ?>
                                                <div class="hsw-agd__item">
                                                        <?php if ( $row['q'] ) : ?><h4 class="hsw-agd__q"><?php echo esc_html( $row['q'] ); ?></h4><?php endif; ?>
                                                        <?php if ( $row['a'] ) : ?><p class="hsw-agd__a"><?php echo esc_html( $row['a'] ); ?></p><?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                </div>
                        </section>

                        <!-- =================== MOBILE GUIDE MODAL =================== -->
                        <?php echo HSW_Assets::sheet_guard(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- literal style tag. ?>
                        <div class="hsw-agd__modal hsw-m" data-hsw-sheet="hsw-guide" role="dialog" aria-modal="true" aria-labelledby="hsw-guide-modal-title" aria-hidden="true">
                                <div class="hsw-agd__backdrop" data-hsw-close></div>
                                <div class="hsw-agd__panel">
                                        <div class="hsw-agd__mhead">
                                                <h3 class="hsw-agd__mtitle" id="hsw-guide-modal-title"><?php esc_html_e( 'راهنمای خرید و دسته‌بندی', 'hamishop-elementor-widgets' ); ?></h3>
                                                <button type="button" class="hsw-agd__mclose" data-hsw-close aria-label="<?php esc_attr_e( 'بستن', 'hamishop-elementor-widgets' ); ?>"><?php echo HSW_Helpers::icon( 'close' ); ?></button>
                                        </div>
                                        <?php if ( $intro ) : ?>
                                                <p class="hsw-agd__mtext"><?php echo esc_html( $intro ); ?></p>
                                        <?php endif; ?>
                                        <?php if ( $tip ) : ?>
                                                <div class="hsw-agd__tip"><?php echo esc_html( $tip ); ?></div>
                                        <?php endif; ?>
                                        <?php foreach ( $rows as $row ) : ?>
                                                <?php if ( '' === $row['q'] ) : ?>
                                                        <?php continue; ?>
                                                <?php endif; ?>
                                                <details class="hsw-agd__mfaq">
                                                        <summary><?php echo esc_html( $row['q'] ); ?></summary>
                                                        <?php if ( $row['a'] ) : ?><span><?php echo esc_html( $row['a'] ); ?></span><?php endif; ?>
                                                </details>
                                        <?php endforeach; ?>
                                        <button type="button" class="hsw-agd__ok" data-hsw-close><?php esc_html_e( 'متوجه شدم', 'hamishop-elementor-widgets' ); ?></button>
                                </div>
                        </div>

                        <?php if ( $schema ) : ?>
                                <?php $json = $this->faq_schema_json( $rows ); ?>
                                <?php if ( '' !== $json ) : ?>
                                        <script type="application/ld+json"><?php echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- encoded JSON-LD. ?></script>
                                <?php endif; ?>
                        <?php endif; ?>

                </div>
                <?php
        }

        /**
         * FAQPage JSON-LD for the rendered questions.
         *
         * @param array $rows [ q, a ] rows.
         * @return string
         */
        protected function faq_schema_json( $rows ) {
                $items = array();
                foreach ( $rows as $row ) {
                        if ( '' === $row['q'] || '' === $row['a'] ) {
                                continue;
                        }
                        $items[] = array(
                                '@type'          => 'Question',
                                'name'           => wp_strip_all_tags( $row['q'] ),
                                'acceptedAnswer' => array(
                                        '@type' => 'Answer',
                                        'text'  => wp_strip_all_tags( $row['a'] ),
                                ),
                        );
                }
                if ( empty( $items ) ) {
                        return '';
                }
                $json = wp_json_encode(
                        array(
                                '@context'   => 'https://schema.org',
                                '@type'      => 'FAQPage',
                                'mainEntity' => $items,
                        ),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                return $json ? str_replace( '</', '<\/', $json ) : '';
        }
}
