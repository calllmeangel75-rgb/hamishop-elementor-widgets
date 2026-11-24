<?php
/**
 * Base for single-product-page widgets.
 * Adds local font dependency, current-product resolution with editor demo data,
 * variations payload for the JS state engine and reusable style-control builders.
 *
 * @package HamiShop_Elementor_Widgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

abstract class HSW_Product_Base extends HSW_Widget_Base {

        public function get_categories() {
                return array( 'hamishop-single' );
        }

        public function get_style_depends() {
                return array( 'hsw-fonts', 'hsw-product' );
        }

        public function get_script_depends() {
                return array( 'hsw-product' );
        }

        /* =========================================================================
         *  PRODUCT RESOLUTION
         * ====================================================================== */

        /**
         * Current WooCommerce product (single product / theme-builder context).
         */
        protected function current_product() {
                global $product;
                if ( $product instanceof WC_Product ) {
                        return $product;
                }
                $post_id = get_the_ID();
                if ( $post_id && 'product' === get_post_type( $post_id ) ) {
                        return wc_get_product( $post_id );
                }
                return null;
        }

        /**
         * True while rendering inside the Elementor editor / preview iframe.
         */
        protected function is_editor_context() {
                if ( ! class_exists( '\Elementor\Plugin' ) ) {
                        return false;
                }
                $el = \Elementor\Plugin::$instance;
                return ( isset( $el->editor ) && $el->editor->is_edit_mode() )
                        || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
        }

        /** @var WC_Product|null|false Cached editor-preview product (false = not resolved yet). */
        private static $preview_product_cache = false;

        /**
         * Real product used while building a template in the editor.
         *
         * A single-product template has no queried product in the editor, so
         * before falling back to the Samsung design mock we resolve the latest
         * published product — the template preview then shows 100% real data
         * (title, price, gallery, variations, specs) instead of fake content.
         *
         * @return WC_Product|null
         */
        protected function preview_product() {
                if ( false !== self::$preview_product_cache ) {
                        return self::$preview_product_cache;
                }
                self::$preview_product_cache = null;

                if ( ! $this->is_editor_context() || ! function_exists( 'wc_get_products' ) ) {
                        return null;
                }

                $ids = wc_get_products(
                        array(
                                'limit'   => 1,
                                'status'  => 'publish',
                                'orderby' => 'date',
                                'order'   => 'DESC',
                                'return'  => 'ids',
                        )
                );
                if ( ! empty( $ids ) ) {
                        $product = wc_get_product( $ids[0] );
                        if ( $product instanceof WC_Product ) {
                                self::$preview_product_cache = $product;
                        }
                }
                return self::$preview_product_cache;
        }

        /**
         * True only when there is NO product anywhere (not even a preview one)
         * and we are inside the editor — the design mock is a last resort.
         */
        protected function is_demo() {
                return $this->is_editor_context() && ! $this->current_product() && ! $this->preview_product();
        }

        /**
         * Product for rendering + whether demo (Samsung mock) data should be used.
         *
         * Editor: the queried product, else the latest published product
         * (real preview), else the design mock. Front-end: the real queried
         * product only — never the mock.
         *
         * @return array [ WC_Product|null $product, bool $demo ]
         */
        protected function product_or_demo() {
                $product = $this->current_product();
                if ( ! $product ) {
                        $product = $this->preview_product();
                }
                return array( $product, null === $product && $this->is_editor_context() );
        }

        /* =========================================================================
         *  DATA HELPERS
         * ====================================================================== */

        /**
         * Display prices without currency symbol (design renders «تومان» separately).
         */
        protected function display_prices( $product ) {
                if ( ! $product ) {
                        return array( 'sale' => 0, 'regular' => 0, 'discount' => 0 );
                }
                if ( HSW_Helpers::is_call_for_price( $product ) ) {
                        return array( 'sale' => 0, 'regular' => 0, 'discount' => 0, 'cfp' => true );
                }
                if ( $product->is_type( 'variable' ) ) {
                        $sale    = (float) $product->get_variation_price( 'min', true );
                        $regular = (float) $product->get_variation_regular_price( 'min', true );
                } else {
                        $sale    = (float) wc_get_price_to_display( $product );
                        $regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
                }
                $discount = ( $regular > 0 && $sale > 0 && $sale < $regular ) ? (int) round( ( ( $regular - $sale ) / $regular ) * 100 ) : 0;
                return array( 'sale' => $sale, 'regular' => $regular, 'discount' => $discount );
        }

        /**
         * Attributes a **simple** product asks the customer to pick.
         *
         * A simple product has no variations, so WooCommerce prints its
         * attributes as a specification row and nothing else. A shop that sells
         * one product in three colours therefore had no way to let the customer
         * say which colour — the archive's colour filter knew the terms, the
         * product page did not. Every visible attribute with more than one
         * option becomes a picker; the buy button stays locked until each one is
         * answered.
         *
         * @param WC_Product|null $product Product.
         * @return array<int,array{tax:string,label:string,type:string,terms:array<int,array{slug:string,name:string,hex:string}>}>
         */
        protected function pickable_attributes( $product ) {
                if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
                        return array();
                }

                $out = array();

                foreach ( $product->get_attributes() as $attribute ) {
                        if ( ! $attribute instanceof WC_Product_Attribute ) {
                                continue;
                        }
                        /* Hidden specs stay specs; variation attributes belong to the variation picker. */
                        if ( ! $attribute->get_visible() || $attribute->get_variation() ) {
                                continue;
                        }

                        $taxonomy = (string) $attribute->get_name();
                        $terms    = array();

                        if ( $attribute->is_taxonomy() ) {
                                $list = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'all' ) );
                                if ( is_wp_error( $list ) ) {
                                        continue;
                                }
                                foreach ( $list as $term ) {
                                        $hex = '';
                                        foreach ( array( 'color', 'colour' ) as $meta_key ) {
                                                $maybe = get_term_meta( $term->term_id, $meta_key, true );
                                                if ( is_string( $maybe ) && '' !== trim( $maybe ) ) {
                                                        $hex = trim( $maybe );
                                                        break;
                                                }
                                        }
                                        /* No colour meta on the term — a shop that just
                                           typed «سبز» still deserves a green dot. */
                                        if ( '' === $hex && class_exists( 'HSW_Helpers' ) ) {
                                                $hex = HSW_Helpers::color_from_name( $term->name );
                                        }
                                        $terms[] = array(
                                                'slug' => (string) $term->slug,
                                                'name' => (string) $term->name,
                                                'hex'  => $hex,
                                        );
                                }
                        } else {
                                foreach ( (array) $attribute->get_options() as $value ) {
                                        $value = trim( (string) $value );
                                        if ( '' === $value ) {
                                                continue;
                                        }
                                        /*
                                         * The value posted with the add-to-cart request is
                                         * the option as the shop owner typed it, not its
                                         * slug: a slug of a Persian option is itself
                                         * percent-encoded (`%d8%a2…`), and
                                         * sanitize_text_field() strips those octets, so
                                         * the pick arrived empty and was dropped.
                                         */
                                        $terms[] = array(
                                                'slug' => $value,
                                                'name' => $value,
                                                'hex'  => '',
                                        );
                                }
                        }

                        /* One option is not a question — nothing to ask. */
                        if ( count( $terms ) < 2 ) {
                                continue;
                        }

                        $label = $attribute->is_taxonomy()
                                ? wc_attribute_label( $taxonomy, $product )
                                : (string) $attribute->get_name();

                        $probe = strtolower( $taxonomy . ' ' . $label );
                        $out[] = array(
                                'tax'   => $taxonomy,
                                'label' => $label,
                                'type'  => ( false !== strpos( $probe, 'color' ) || false !== strpos( $probe, 'colour' ) || false !== strpos( $label, 'رنگ' ) ) ? 'color' : 'text',
                                'terms' => $terms,
                        );
                }

                return $out;
        }

        /**
         * Full variations payload for the JS variant engine.
         * Attribute values are resolved to display labels (term names).
         */
        protected function variations_payload( $product ) {
                if ( ! $product || ! $product->is_type( 'variable' ) ) {
                        return array();
                }
                $cfp = HSW_Helpers::is_call_for_price( $product );

                /* How many of each variation the cart already holds. */
                $cart_qty = array();
                if ( function_exists( 'WC' ) && WC()->cart ) {
                        foreach ( WC()->cart->get_cart() as $line ) {
                                $vid = isset( $line['variation_id'] ) ? (int) $line['variation_id'] : 0;
                                if ( $vid > 0 ) {
                                        $cart_qty[ $vid ] = ( isset( $cart_qty[ $vid ] ) ? $cart_qty[ $vid ] : 0 ) + (int) $line['quantity'];
                                }
                        }
                }

                $out = array();
                foreach ( $product->get_available_variations() as $v ) {
                        if ( empty( $v['variation_id'] ) ) {
                                continue;
                        }
                        $var = wc_get_product( $v['variation_id'] );
                        if ( ! $var ) {
                                continue;
                        }
                        $attrs         = array();
                        $product_attrs = $product->get_attributes();
                        foreach ( $var->get_attributes() as $key => $slug ) {
                                $slug = (string) $slug;
                                if ( '' === $slug ) {
                                        continue; // "any value" — wildcard, let the JS match.
                                }

                                /*
                                 * The variation key can be the percent-encoded form
                                 * (`pa_%d8%b1…`) while the taxonomy is registered as
                                 * `pa_رنگ`. Resolve both and publish the value under
                                 * both keys so the picker's map always matches.
                                 */
                                $real  = $this->real_taxonomy( $key );
                                $label = $slug;

                                if ( '' !== $real ) {
                                        $term = get_term_by( 'slug', $slug, $real );
                                        if ( ! $term instanceof WP_Term ) {
                                                $decoded = rawurldecode( $slug );
                                                foreach ( array( $decoded, sanitize_title( $decoded ) ) as $candidate ) {
                                                        $term = get_term_by( 'slug', $candidate, $real );
                                                        if ( $term instanceof WP_Term ) {
                                                                break;
                                                        }
                                                }
                                        }
                                        if ( $term instanceof WP_Term ) {
                                                $label = $term->name;
                                        }
                                } else {
                                        /* Custom (non-taxonomy) attribute: map the stored slug back to its display option. */
                                        $attr = isset( $product_attrs[ $key ] ) && $product_attrs[ $key ] instanceof WC_Product_Attribute ? $product_attrs[ $key ] : $this->find_attribute( $product, $key );
                                        if ( $attr ) {
                                                foreach ( $attr->get_options() as $opt ) {
                                                        if ( sanitize_title( $opt ) === $slug || (string) $opt === $slug ) {
                                                                $label = $opt;
                                                                break;
                                                        }
                                                }
                                        }
                                }

                                $attrs[ $key ] = $label;
                                /*
                                 * Publish every spelling the picker may use: the
                                 * stored key (`color`, `%d8%b3…`), the taxonomy
                                 * when there is one, and the readable name.
                                 * Without the stored key the JS matcher compared
                                 * `Color` with `color` and gave up quietly.
                                 */
                                $canonical = $this->attr_key( $key );
                                if ( '' !== $canonical ) {
                                        $attrs[ $canonical ] = $label;
                                }
                                $decoded = rawurldecode( (string) $key );
                                if ( '' !== $decoded ) {
                                        $attrs[ $decoded ] = $label;
                                }
                                if ( '' !== $real && $real !== $key ) {
                                        $attrs[ $real ] = $label;
                                }
                        }
                        $regular = (float) $var->get_regular_price();
                        $sale    = (float) $var->get_price();
                        /*
                         * Only the variation's own photo: read the meta directly,
                         * because WC_Product_Variation::get_image_id() silently
                         * returns the parent image when the variation has none.
                         * Repeating the parent URL on every row added ~95 bytes
                         * per variation to the inline JSON (3.8 KB on a
                         * 40-variation product) for no visual change.
                         */
                        $img_id  = (int) get_post_meta( $var->get_id(), '_thumbnail_id', true );
                        $save    = ( ! $cfp && $regular > 0 && $sale > 0 && $sale < $regular ) ? ( $regular - $sale ) : 0;
                        $out[]   = array(
                                'id'        => $var->get_id(),
                                'price'     => $cfp ? '' : HSW_Helpers::price_num( $sale > 0 ? $sale : $regular ),
                                'regular'   => $cfp ? '' : HSW_Helpers::price_num( $regular ),
                                'discount'  => $cfp ? 0 : HSW_Helpers::discount_percent( $var ),
                                'image'     => $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_single' ) : '',
                                'in_stock'  => $var->is_in_stock(),
                                'attrs'     => $attrs,
                                /*
                                 * The stepper follows the *selected* variation:
                                 * switching from a variation that is in the cart
                                 * to one that is not must close it again.
                                 */
                                'cart_qty'  => isset( $cart_qty[ $var->get_id() ] ) ? (int) $cart_qty[ $var->get_id() ] : 0,
                                'save_html' => $save > 0 ? HSW_Helpers::price_num( $save ) . ' ' . __( 'تومان تخفیف', 'hamishop-elementor-widgets' ) : '',
                        );
                }
                return $out;
        }

        /**
         * Comparable form of an attribute key.
         *
         * WooCommerce mixes four spellings for the same attribute:
         * `pa_رنگ` (registered taxonomy), `pa_%d8%b1%d9%86%da%af` (what
         * `WC_Product_Attribute::get_name()` keeps), `رنگ جلد` (the label a shop
         * owner typed) and `%d8%b1%d9%86%da%af-%d8%ac%d9%84%d8%af` (the
         * `sanitize_title()` key WooCommerce stores on each variation).
         *
         * Comparing the `sanitize_title()` form is what makes the last two the
         * same attribute. Decoding alone was not enough: it turns the stored key
         * into `رنگ-جلد` (hyphen) and the typed name into `رنگ جلد` (space), so
         * the colour picker of any custom attribute with a space in its name
         * vanished from the page.
         *
         * @param string $key Attribute key.
         * @return string
         */
        protected function normalize_attribute_key( $key ) {
                $key = rawurldecode( (string) $key );
                $key = strtolower( (string) preg_replace( '/\s+/u', ' ', trim( $key ) ) );
                $canonical = strtolower( (string) sanitize_title( $key ) );
                return '' !== $canonical ? $canonical : $key;
        }

        /**
         * The key WooCommerce itself uses for this attribute inside a variation.
         *
         * `WC_Product_Variation::get_attributes()` is keyed by the
         * `sanitize_title()` form (`color`, `%d8%b3%d8%a7%db%8c%d8%b2`, …), while
         * the picker used to publish the typed label (`Color`, `سایز`). The JS
         * matcher compares the two maps literally, so every custom attribute
         * (Latin or Persian, taxonomy or not) silently matched no variation and
         * the first variation was added whatever the customer picked.
         *
         * @param string $key Attribute name in any spelling.
         * @return string
         */
        protected function attr_key( $key ) {
                $taxonomy = (string) $key;
                $real     = $this->real_taxonomy( $taxonomy );
                if ( '' !== $real ) {
                        return $real;
                }
                $decoded   = rawurldecode( $taxonomy );
                $canonical = sanitize_title( $decoded );
                return '' !== $canonical ? $canonical : $taxonomy;
        }

        /**
         * Locate a WC_Product_Attribute whatever spelling the caller uses.
         *
         * @param WC_Product|null $product  Product.
         * @param string          $taxonomy Attribute key.
         * @return WC_Product_Attribute|null
         */
        protected function find_attribute( $product, $taxonomy ) {
                if ( ! $product ) {
                        return null;
                }
                $attrs = $product->get_attributes();
                if ( empty( $attrs ) ) {
                        return null;
                }

                $wanted = $this->normalize_attribute_key( $taxonomy );
                foreach ( $attrs as $key => $attr ) {
                        if ( (string) $key === (string) $taxonomy ) {
                                return $attr;
                        }
                        if ( $this->normalize_attribute_key( $key ) === $wanted ) {
                                return $attr;
                        }
                }
                return null;
        }

        /**
         * The taxonomy actually registered in WordPress for an attribute key.
         *
         * @param string $taxonomy Attribute key (any spelling).
         * @return string Registered taxonomy name or '' for custom attributes.
         */
        protected function real_taxonomy( $taxonomy ) {
                $taxonomy = (string) $taxonomy;
                $decoded  = rawurldecode( $taxonomy );
                foreach ( array( $taxonomy, $decoded, sanitize_title( $decoded ) ) as $candidate ) {
                        if ( '' !== $candidate && taxonomy_exists( $candidate ) ) {
                                return $candidate;
                        }
                }
                return '';
        }

        /**
         * Slugs used by this product's variations for one attribute.
         *
         * `get_variation_attributes()` keys are decoded, values are slugs; both
         * spellings are returned so a term can be matched either way.
         *
         * @param WC_Product|null $product  Product.
         * @param string          $taxonomy Attribute key.
         * @return string[]
         */
        protected function variation_slugs( $product, $taxonomy ) {
                $out = array();
                if ( ! $product || ! $product->is_type( 'variable' ) ) {
                        return $out;
                }
                $wanted = $this->normalize_attribute_key( $taxonomy );
                foreach ( $product->get_variation_attributes() as $name => $options ) {
                        if ( $this->normalize_attribute_key( $name ) !== $wanted ) {
                                continue;
                        }
                        foreach ( (array) $options as $slug ) {
                                $slug = (string) $slug;
                                if ( '' === $slug ) {
                                        continue;
                                }
                                $out[ $slug ]              = true;
                                $out[ rawurldecode( $slug ) ] = true;
                        }
                }
                return array_keys( $out );
        }

        /**
         * Is this term slug one of the allowed variation slugs?
         *
         * @param string   $slug    Term slug.
         * @param string[] $allowed Slugs from variation_slugs().
         * @return bool
         */
        protected function slug_in_list( $slug, array $allowed ) {
                if ( empty( $allowed ) ) {
                        return true;
                }
                $decoded = rawurldecode( (string) $slug );
                foreach ( $allowed as $candidate ) {
                        if ( (string) $candidate === (string) $slug ) {
                                return true;
                        }
                        if ( rawurldecode( (string) $candidate ) === $decoded ) {
                                return true;
                        }
                }
                return false;
        }

        /**
         * Human label of an attribute, without WooCommerce's «محصول » prefix.
         *
         * The Persian WooCommerce build stores attribute labels as
         * «محصول رنگ», which reads wrong above a colour picker.
         *
         * @param string $taxonomy Attribute key.
         * @return string
         */
        protected function attribute_label( $taxonomy ) {
                $real  = $this->real_taxonomy( $taxonomy );
                $label = '';

                if ( $real && function_exists( 'wc_attribute_label' ) ) {
                        $label = (string) wc_attribute_label( $real );
                }
                if ( '' === $label ) {
                        $tax = get_taxonomy( $real ? $real : $taxonomy );
                        if ( $tax ) {
                                $label = ! empty( $tax->labels->singular_name ) ? (string) $tax->labels->singular_name : (string) $tax->labels->name;
                        }
                }
                if ( '' === $label ) {
                        $label = (string) $taxonomy;
                }

                return trim( (string) preg_replace( '/^محصول\s+/u', '', $label ) );
        }

        /**
         * Terms of a product attribute taxonomy with a real swatch color.
         *
         * WooCommerce itself has no color column, but many swatch plugins store
         * one in term meta (`color`, `product_attribute_color`, …). We honour
         * that first, then fall back to the term name (blue/red/آبی/…). The
         * Elementor repeater map is still the final override in the widget.
         *
         * @param WC_Product|null $product  Product.
         * @param string          $taxonomy Attribute taxonomy slug.
         * @return array<int,array{name:string,slug:string,label:string,color:string}>
         */
        protected function attribute_terms( $product, $taxonomy ) {
                if ( ! $product || ! $taxonomy ) {
                        return array();
                }

                $attr = $this->find_attribute( $product, $taxonomy );
                if ( ! $attr ) {
                        return array();
                }

                /*
                 * A variation attribute is an option the customer *must* pick, so
                 * hiding it from the "additional information" table is not a
                 * reason to drop the picker (that is how a colour picker
                 * disappeared from products whose attributes were marked
                 * "not visible on the product page").
                 */
                if ( ! $attr->get_visible() && ! $attr->get_variation() ) {
                        return array();
                }

                $real  = $this->real_taxonomy( $attr->get_name() );
                $terms = array();

                if ( '' !== $real ) {
                        $allowed = $this->variation_slugs( $product, $real );
                        $list    = wc_get_product_terms(
                                $product->get_id(),
                                $real,
                                array( 'fields' => 'all' )
                        );
                        if ( is_wp_error( $list ) || empty( $list ) ) {
                                $list = $attr->get_terms();
                        }

                        foreach ( (array) $list as $term ) {
                                if ( ! $term instanceof WP_Term ) {
                                        continue;
                                }
                                /* Keep only options this product actually varies on. */
                                if ( ! $this->slug_in_list( $term->slug, $allowed ) ) {
                                        continue;
                                }
                                $terms[] = array(
                                        'name'  => $term->name,
                                        'slug'  => $term->slug,
                                        'label' => $this->attribute_value_label( $real, $term->name ),
                                        'color' => $this->term_color( $term, $term->name, '' ),
                                );
                        }
                }

                if ( empty( $terms ) && '' === $real ) {
                        foreach ( $attr->get_options() as $opt ) {
                                /* A custom attribute is often typed as «قرمز، مشکی». */
                                $parts = preg_split( '/\s*[,،]\s*/u', (string) $opt );
                                foreach ( is_array( $parts ) ? $parts : array( $opt ) as $part ) {
                                        $part = trim( (string) $part );
                                        if ( '' === $part ) {
                                                continue;
                                        }
                                        $terms[] = array(
                                                'name'  => $part,
                                                'slug'  => sanitize_title( $part ),
                                                'label' => $this->attribute_value_label( $taxonomy, $part ),
                                                'color' => $this->term_color( null, $part, '' ),
                                        );
                                }
                        }
                }

                return $terms;
        }

        /**
         * Is this attribute a color attribute? (pa_color, colour, رنگ…)
         *
         * @param string $taxonomy Attribute taxonomy slug or label.
         * @return bool
         */
        protected function is_color_attribute( $taxonomy ) {
                $taxonomy = (string) $taxonomy;
                $decoded  = rawurldecode( $taxonomy );
                $slug     = strtolower( $decoded );

                if ( false !== strpos( $slug, 'color' ) || false !== strpos( $slug, 'colour' ) ) {
                        return true;
                }
                if ( false !== strpos( $decoded, 'رنگ' ) ) {
                        return true;
                }

                /* Registered taxonomy / WooCommerce attribute label. */
                $real = $this->real_taxonomy( $taxonomy );
                if ( '' !== $real ) {
                        $tax = get_taxonomy( $real );
                        if ( $tax ) {
                                $label = (string) ( $tax->labels->singular_name ?? $tax->labels->name );
                                if ( false !== strpos( $label, 'رنگ' ) ) {
                                        return true;
                                }
                        }
                        if ( function_exists( 'wc_attribute_label' ) && false !== strpos( (string) wc_attribute_label( $real ), 'رنگ' ) ) {
                                return true;
                        }
                }

                return false;
        }

        /**
         * Human label for an attribute value (Persian names for common color
         * terms entered in English). Filterable for stores that intentionally
         * keep English labels.
         *
         * @param string $taxonomy Attribute taxonomy slug.
         * @param string $value    Raw term name.
         * @return string
         */
        protected function attribute_value_label( $taxonomy, $value ) {
                $label = $this->is_color_attribute( $taxonomy ) ? $this->color_name_label( $value ) : $value;
                return (string) apply_filters( 'hsw_attribute_value_label', $label, $value, $taxonomy );
        }

        /**
         * Localize a comma-separated color value list from `get_attribute()`.
         *
         * @param string $value Raw value, e.g. "blue, red".
         * @return string
         */
        protected function localize_color_value_list( $value ) {
                $parts = preg_split( '/\s*[,،]\s*/u', (string) $value );
                if ( ! is_array( $parts ) || count( $parts ) < 2 ) {
                        return $this->color_name_label( trim( (string) $value ) );
                }
                $labels = array();
                foreach ( $parts as $part ) {
                        $part = trim( $part );
                        if ( '' !== $part ) {
                                $labels[] = $this->color_name_label( $part );
                        }
                }
                return implode( '، ', $labels );
        }

        /**
         * Color stored on a term by common swatch plugins, then name fallback.
         *
         * @param WP_Term|null $term Term object (optional).
         * @param string       $name Term name fallback.
         * @return string CSS color (never empty).
         */
        protected function term_color( $term, $name = '', $fallback = '#cccccc' ) {
                if ( $term instanceof WP_Term ) {
                        foreach ( array( 'color', 'product_attribute_color', 'swatch_color', 'color_hex', 'hex', '_color' ) as $meta_key ) {
                                $raw = get_term_meta( $term->term_id, $meta_key, true );
                                if ( is_array( $raw ) ) {
                                        foreach ( array( 'color', 'hex', 'value' ) as $sub_key ) {
                                                if ( isset( $raw[ $sub_key ] ) ) {
                                                        $color = $this->normalize_css_color( $raw[ $sub_key ] );
                                                        if ( '' !== $color ) {
                                                                return $color;
                                                        }
                                                }
                                        }
                                        continue;
                                }
                                $color = $this->normalize_css_color( $raw );
                                if ( '' !== $color ) {
                                        return $color;
                                }
                        }
                }
                $color = $this->color_name_hex( $name ? $name : ( $term instanceof WP_Term ? $term->name : '' ) );
                return '' !== $color ? $color : (string) $fallback;
        }

        /**
         * Validate a CSS color value before placing it in an inline style.
         *
         * @param mixed $value Raw meta value.
         * @return string Safe color or ''.
         */
        protected function normalize_css_color( $value ) {
                if ( ! is_scalar( $value ) ) {
                        return '';
                }
                $value = trim( (string) $value );
                if ( '' === $value ) {
                        return '';
                }
                if ( preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value ) ) {
                        return strtolower( $value );
                }
                if ( preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/-]+\)$/i', $value ) ) {
                        return strtolower( preg_replace( '/\s+/', ' ', $value ) );
                }
                $named = array( 'black', 'white', 'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink', 'gray', 'grey', 'silver', 'gold', 'brown', 'beige', 'navy', 'turquoise', 'olive' );
                return in_array( strtolower( $value ), $named, true ) ? strtolower( $value ) : '';
        }

        /**
         * Friendly Persian labels for the most common English color terms.
         *
         * @param string $name Term name.
         * @return string
         */
        protected function color_name_label( $name ) {
                $key = $this->normalize_color_key( $name );
                $map = array(
                        'titanium black'   => 'مشکی تیتانیومی',
                        'titanium gray'    => 'خاکستری تیتانیومی',
                        'titanium grey'    => 'خاکستری تیتانیومی',
                        'titanium blue'    => 'آبی تیتانیومی',
                        'titanium cream'   => 'کرم تیتانیومی',
                        'titanium purple'  => 'بنفش تیتانیومی',
                        'black'            => 'مشکی',
                        'مشکی'             => 'مشکی',
                        'سیاه'             => 'مشکی',
                        'white'            => 'سفید',
                        'سفید'             => 'سفید',
                        'red'              => 'قرمز',
                        'قرمز'             => 'قرمز',
                        'سرخ'              => 'قرمز',
                        'blue'             => 'آبی',
                        'آبی'              => 'آبی',
                        'navy'             => 'سرمه‌ای',
                        'سرمه ای'          => 'سرمه‌ای',
                        'سرمه‌ای'          => 'سرمه‌ای',
                        'green'            => 'سبز',
                        'سبز'              => 'سبز',
                        'yellow'           => 'زرد',
                        'زرد'              => 'زرد',
                        'orange'           => 'نارنجی',
                        'نارنجی'           => 'نارنجی',
                        'purple'           => 'بنفش',
                        'بنفش'             => 'بنفش',
                        'pink'             => 'صورتی',
                        'صورتی'            => 'صورتی',
                        'gray'             => 'خاکستری',
                        'grey'             => 'خاکستری',
                        'خاکستری'          => 'خاکستری',
                        'طوسی'             => 'خاکستری',
                        'silver'           => 'نقره‌ای',
                        'نقره ای'          => 'نقره‌ای',
                        'نقره‌ای'          => 'نقره‌ای',
                        'gold'             => 'طلایی',
                        'طلایی'            => 'طلایی',
                        'brown'            => 'قهوه‌ای',
                        'قهوه ای'          => 'قهوه‌ای',
                        'قهوه‌ای'          => 'قهوه‌ای',
                        'beige'            => 'بژ',
                        'بژ'               => 'بژ',
                        'cream'            => 'کرم',
                        'کرم'              => 'کرم',
                        'turquoise'        => 'فیروزه‌ای',
                        'فیروزه ای'        => 'فیروزه‌ای',
                        'فیروزه‌ای'        => 'فیروزه‌ای',
                        'olive'            => 'زیتونی',
                        'زیتونی'           => 'زیتونی',
                );
                if ( isset( $map[ $key ] ) ) {
                        return $map[ $key ];
                }
                foreach ( $map as $needle => $label ) {
                        if ( false !== strpos( $key, $needle ) ) {
                                return $label;
                        }
                }
                return (string) $name;
        }

        /**
         * A safe color for common color names (English + Persian).
         *
         * @param string $name Term name.
         * @return string Hex color or ''.
         */
        protected function color_name_hex( $name ) {
                $key = $this->normalize_color_key( $name );
                $map = array(
                        'titanium black'   => '#202022',
                        'titanium gray'    => '#706e6b',
                        'titanium grey'    => '#706e6b',
                        'titanium blue'    => '#3b5f8a',
                        'titanium cream'   => '#e3decf',
                        'titanium purple'  => '#494554',
                        'black'            => '#202022',
                        'مشکی'             => '#202022',
                        'سیاه'             => '#202022',
                        'white'            => '#ffffff',
                        'سفید'             => '#ffffff',
                        'red'              => '#dd3333',
                        'قرمز'             => '#dd3333',
                        'سرخ'              => '#dd3333',
                        'blue'             => '#1e73be',
                        'آبی'              => '#1e73be',
                        'navy'             => '#1f2a44',
                        'سرمه‌ای'          => '#1f2a44',
                        'green'            => '#2e7d32',
                        'سبز'              => '#2e7d32',
                        'yellow'           => '#f2c200',
                        'زرد'              => '#f2c200',
                        'orange'           => '#ef7d1a',
                        'نارنجی'           => '#ef7d1a',
                        'purple'           => '#7b4bb7',
                        'بنفش'             => '#7b4bb7',
                        'pink'             => '#e26a9a',
                        'صورتی'            => '#e26a9a',
                        'gray'             => '#8a8a8a',
                        'grey'             => '#8a8a8a',
                        'خاکستری'          => '#8a8a8a',
                        'طوسی'             => '#8a8a8a',
                        'silver'           => '#c0c0c0',
                        'نقره‌ای'          => '#c0c0c0',
                        'gold'             => '#d4af37',
                        'طلایی'            => '#d4af37',
                        'brown'            => '#795548',
                        'قهوه‌ای'          => '#795548',
                        'beige'            => '#d8c3a5',
                        'بژ'               => '#d8c3a5',
                        'cream'            => '#efe6d2',
                        'کرم'              => '#efe6d2',
                        'turquoise'        => '#1abc9c',
                        'فیروزه‌ای'        => '#1abc9c',
                        'olive'            => '#4b5320',
                        'زیتونی'           => '#4b5320',
                );
                if ( isset( $map[ $key ] ) ) {
                        return $map[ $key ];
                }
                $compact = str_replace( ' ', '', $key );
                foreach ( $map as $needle => $hex ) {
                        if ( '' === $needle ) {
                                continue;
                        }
                        $plain = $this->normalize_color_key( $needle );
                        if ( false !== strpos( $key, $plain ) || ( '' !== $compact && str_replace( ' ', '', $plain ) === $compact ) ) {
                                return $hex;
                        }
                }
                return '';
        }

        /**
         * Normalize a term name for color matching (lowercase, separators).
         *
         * @param string $name Raw name.
         * @return string
         */
        protected function normalize_color_key( $name ) {
                $key = trim( wp_strip_all_tags( (string) $name ) );
                $key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $key, 'UTF-8' ) : strtolower( $key );
                /*
                 * «نقره‌ای» with a ZWNJ, «نقره ای» with a space, «نقره_ای» and
                 * «نقره-ای» are the same colour to a shop owner but four
                 * different strings to a hash lookup — silver then rendered as a
                 * text chip instead of a swatch. Every joiner becomes a space.
                 */
                $key = str_replace(
                        array( '_', '-', 'ـ', "\u{200c}", "\u{200d}", "\u{00a0}", "\u{200e}", "\u{200f}" ),
                        ' ',
                        $key
                );
                $key = preg_replace( '/\s+/u', ' ', $key );
                return trim( (string) $key );
        }

        /**
         * Key/value rows from product attributes (specs tab/accordion).
         *
         * @param WC_Product|null $product      Product.
         * @param bool            $skip_options Drop variation / colour attributes.
         * @return array
         */
        protected function specs_rows( $product, $skip_options = false ) {
                if ( ! $product ) {
                        return array();
                }
                $rows = array();
                foreach ( $product->get_attributes() as $attribute ) {
                        if ( ! $attribute->get_visible() ) {
                                continue;
                        }
                        /*
                         * «ویژگی‌های شاخص کالا» must list specs, not the choices
                         * of a picker: «محصول رنگ: قرمز، مشکی» is an option list
                         * that already has its own swatches above the price.
                         */
                        if ( $skip_options && ( $attribute->get_variation() || $this->is_color_attribute( $attribute->get_name() ) ) ) {
                                continue;
                        }
                        $label = $this->attribute_label( $attribute->get_name() );
                        $value = $product->get_attribute( $attribute->get_name() );
                        if ( '' === trim( (string) $value ) ) {
                                continue;
                        }
                        if ( $attribute->is_taxonomy() && $this->is_color_attribute( $attribute->get_name() ) ) {
                                $value = $this->localize_color_value_list( $value );
                        }
                        $rows[] = array( 'k' => $label, 'v' => $value );
                }
                return $rows;
        }

        /**
         * Normalize a feature label/value for duplicate detection.
         *
         * @param string $text Raw text.
         * @return string
         */
        protected function feature_key( $text ) {
                $text = trim( wp_strip_all_tags( (string) $text ) );
                $text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
                $text = str_replace( array( 'ي', 'ك', '‌', ':', '：', '(', ')', '（', '）' ), array( 'ی', 'ک', ' ', '', '', '', '', '', '' ), $text );
                $text = preg_replace( '/[\s\p{Z}]+/u', ' ', $text );
                return trim( (string) $text );
        }

        /**
         * Split one short-description bullet into a label/value row.
         *
         * Product editors commonly enter short descriptions as either
         * `<li>طرح: ساده</li>` items or one field per line. Splitting the
         * first colon keeps the label visible in the feature block instead of
         * printing the whole "طرح: ساده" string as an unlabelled line.
         *
         * @param string $bullet Raw bullet text.
         * @return array{ k: string, v: string }
         */
        protected function feature_from_bullet( $bullet ) {
                $text = trim( wp_strip_all_tags( (string) $bullet ) );
                $text = preg_replace( '/^\s*[-–—•*]+\s*/u', '', $text );
                if ( preg_match( '/^([^:：]{1,40})[:：]\s*(.+)$/u', (string) $text, $m ) ) {
                        return array( 'k' => trim( $m[1] ), 'v' => trim( $m[2] ) );
                }
                return array( 'k' => '', 'v' => trim( (string) $text ) );
        }

        /**
         * Key/value rows from a two-column HTML table in the short description.
         *
         * Product editors often enter the short description as a table with a
         * «ویژگی | مشخصات محصول» header and one field per row. Stripping tags
         * turns every cell into a separate bullet, so tables need a dedicated
         * parser before the bullet fallback runs.
         *
         * @param WC_Product|null $product Product.
         * @return array [ ['k' => label, 'v' => value], ... ]
         */
        protected function short_description_table_rows( $product ) {
                if ( ! $product ) {
                        return array();
                }
                $desc = (string) $product->get_short_description();
                if ( '' === trim( $desc ) || false === stripos( $desc, '<table' ) ) {
                        return array();
                }

                $sections = array();
                if ( preg_match_all( '/<tbody\b[^>]*>(.*?)<\/tbody>/is', $desc, $matches ) ) {
                        $sections = $matches[1];
                } elseif ( preg_match( '/<table\b[^>]*>(.*?)<\/table>/is', $desc, $matches ) ) {
                        $sections = array( $matches[1] );
                }

                $rows = array();
                foreach ( $sections as $section ) {
                        if ( ! preg_match_all( '/<tr\b[^>]*>(.*?)<\/tr>/is', $section, $trs ) ) {
                                continue;
                        }
                        foreach ( $trs[1] as $tr ) {
                                /* Header cells (`<th>`) are labels, not specs. */
                                if ( preg_match( '/<th\b/i', $tr ) ) {
                                        continue;
                                }
                                if ( ! preg_match_all( '/<t[dh]\b[^>]*>(.*?)<\/t[dh]>/is', $tr, $cells ) ) {
                                        continue;
                                }

                                $values = array();
                                foreach ( $cells[1] as $cell ) {
                                        $cell    = preg_replace( '/<br\s*\/?>/i', ' ', $cell );
                                        $text    = wp_strip_all_tags( (string) $cell );
                                        $text    = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                                        $text    = preg_replace( '/[\s\p{Z}]+/u', ' ', $text );
                                        $values[] = trim( (string) $text );
                                }
                                if ( count( $values ) < 2 ) {
                                        continue;
                                }

                                $label = array_shift( $values );
                                $value = trim( implode( ' ', array_filter( $values, 'strlen' ) ) );
                                if ( '' === $label || '' === $value ) {
                                        continue;
                                }
                                $label_key = $this->feature_key( $label );
                                $value_key = $this->feature_key( $value );
                                if ( in_array( $label_key, array( 'ویژگی', 'ویژگی محصول', 'مشخصه' ), true )
                                        || ( 'مشخصات' === $label_key && false !== strpos( $value_key, 'محصول' ) ) ) {
                                        continue;
                                }
                                $rows[] = array( 'k' => $label, 'v' => $value );
                        }
                }

                return $rows;
        }

        /**
         * Dynamic feature rows for the «ویژگی‌های شاخص» widget.
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max rows; 0 = all rows.
         * @param string          $source  auto | attributes | short_description | manual.
         * @return array [ ['k' => label, 'v' => value], ... ]
         */
        protected function feature_rows( $product, $limit = 0, $source = 'auto' ) {
                if ( ! $product ) {
                        return array();
                }
                $limit  = max( 0, (int) $limit );
                $source = in_array( $source, array( 'auto', 'attributes', 'short_description', 'manual' ), true ) ? $source : 'auto';
                if ( 'manual' === $source ) {
                        return array();
                }

                $rows   = array();
                $labels = array();
                $values = array();
                $add    = function ( $label, $value ) use ( &$rows, &$labels, &$values, $limit ) {
                        $label = trim( wp_strip_all_tags( (string) $label ) );
                        $value = trim( wp_strip_all_tags( (string) $value ) );
                        if ( '' === $value || ( $limit > 0 && count( $rows ) >= $limit ) ) {
                                return;
                        }

                        $key       = $this->feature_key( $label );
                        $value_key = $this->feature_key( $value );
                        if ( '' === $key ) {
                                $key = 'value:' . $value_key;
                        }
                        /* Same field, or the same fact under a longer label such
                           as «کشور» + «کشور تولید کننده» — print it once. */
                        if ( isset( $labels[ $key ] ) || ( '' !== $value_key && isset( $values[ $value_key ] ) ) ) {
                                return;
                        }

                        $labels[ $key ] = true;
                        if ( '' !== $value_key ) {
                                $values[ $value_key ] = true;
                        }
                        $rows[] = array( 'k' => $label, 'v' => $value );
                };

                if ( 'attributes' === $source || 'auto' === $source ) {
                        foreach ( $this->specs_rows( $product, true ) as $row ) {
                                $add( $row['k'], $row['v'] );
                        }
                }

                if ( 'short_description' === $source || 'auto' === $source ) {
                        $table_rows = $this->short_description_table_rows( $product );
                        if ( $table_rows ) {
                                foreach ( $table_rows as $row ) {
                                        $add( $row['k'], $row['v'] );
                                }
                        } else {
                                foreach ( $this->short_description_bullets( $product, 0 ) as $bullet ) {
                                        $row = $this->feature_from_bullet( $bullet );
                                        $add( $row['k'], $row['v'] );
                                }
                        }
                }

                return $limit > 0 ? array_slice( $rows, 0, $limit ) : $rows;
        }

        /**
         * Bullet lines from the product short description (list items or lines).
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max bullets.
         * @return string[]
         */
        protected function short_description_bullets( $product, $limit = 4 ) {
                if ( ! $product ) {
                        return array();
                }
                $desc = (string) $product->get_short_description();
                if ( '' === trim( $desc ) ) {
                        return array();
                }
                $out = array();
                if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/is', $desc, $m ) ) {
                        foreach ( $m[1] as $li ) {
                                $txt = trim( wp_strip_all_tags( $li ) );
                                if ( '' !== $txt ) {
                                        $out[] = $txt;
                                }
                        }
                } else {
                        foreach ( preg_split( '/[\r\n]+/', wp_strip_all_tags( $desc ) ) as $line ) {
                                $txt = trim( $line );
                                if ( '' !== $txt ) {
                                        $out[] = $txt;
                                }
                        }
                }
                return $limit > 0 ? array_slice( $out, 0, $limit ) : $out;
        }

        /**
         * Variation attributes of a variable product that actually have option
         * values (used to auto-detect color/storage attributes per product).
         *
         * @param WC_Product|null $product Product.
         * @return array<string, string[]> attr name => option slugs
         */
        protected function auto_variation_attributes( $product ) {
                if ( ! $product || ! $product->is_type( 'variable' ) ) {
                        return array();
                }
                $out = array();
                foreach ( $product->get_variation_attributes() as $name => $options ) {
                        $options = array_values( array_filter( array_map( 'strval', (array) $options ), 'strlen' ) );
                        if ( $options ) {
                                $out[ $name ] = $options;
                        }
                }
                return $out;
        }

        /**
         * Is this attribute actually used to build variations?
         *
         * A visible colour attribute on a variable product can still be a
         * non-variation attribute. It belongs in the specs table, not in a
         * swatch picker whose selection cannot change anything.
         *
         * @param WC_Product|null $product  Product.
         * @param string          $taxonomy Attribute name/slug.
         * @return bool
         */
        protected function is_variation_attribute( $product, $taxonomy ) {
                if ( ! $product || ! $product->is_type( 'variable' ) || '' === (string) $taxonomy ) {
                        return false;
                }
                $needle = $this->normalize_attribute_key( $taxonomy );
                foreach ( array_keys( $this->auto_variation_attributes( $product ) ) as $name ) {
                        if ( $this->normalize_attribute_key( $name ) === $needle ) {
                                return true;
                        }
                }
                return false;
        }

        /**
         * Best-matching attribute name for a role (color / storage) in a pool.
         *
         * @param array  $pool        attr name => options.
         * @param string $role        'color' | 'storage' | ''.
         * @param bool   $allow_first Fall back to the first attribute when no
         *                            name matches (only safe when the other
         *                            role was already identified).
         * @return string Attribute name or '' when nothing matches.
         */
        protected function pick_attribute( array $pool, $role = '', $allow_first = true ) {
                if ( ! $pool ) {
                        return '';
                }
                $preferred = array(
                        'color'   => array( 'color', 'colour', 'رنگ' ),
                        'storage' => array( 'storage', 'memory', 'capacity', 'ram', 'ssd', 'rom', 'حافظه', 'رم', 'ظرفیت', 'هارد', 'درایو' ),
                );
                if ( isset( $preferred[ $role ] ) ) {
                        foreach ( array_keys( $pool ) as $name ) {
                                $low = strtolower( (string) $name );
                                foreach ( $preferred[ $role ] as $needle ) {
                                        if ( false !== strpos( $low, $needle ) ) {
                                                return $name;
                                        }
                                }
                        }
                }
                /*
                 * A chip group is always better than an empty picker: for the
                 * storage role the leftover attribute is used even when its name
                 * is not in the list above (pa_ssd, pa_ظرفیت, pa_هارد…).
                 */
                if ( 'storage' === $role ) {
                        $allow_first = true;
                }
                return $allow_first ? (string) array_key_first( $pool ) : '';
        }

        /**
         * Latest reviews (name, initials, rating, text, verified-buyer flag).
         *
         * Reviews without a rating are included too, so stores that disable
         * star ratings still see their real comments.
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max reviews, 0 = all.
         * @return array
         */
        /**
         * Approved comments that are reviews for this product.
         *
         * The `type => 'review'` filter looked correct but silently dropped every
         * review migrated from an older WooCommerce (or imported by a plugin):
         * those rows carry an empty `comment_type` while WooCommerce counts them
         * as reviews. The list was then empty while «بر اساس ۲ بازخورد» said two.
         * Ask for the product's approved comments and keep the review-ish types.
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max rows (0 = all).
         * @param string          $status  Comment status: approve|hold.
         * @return WP_Comment[]
         */
        protected function review_comments( $product, $limit = 5, $status = 'approve' ) {
                if ( ! $product ) {
                        return array();
                }

                $args = array(
                        'post_id' => $product->get_id(),
                        'status'  => $status,
                        'orderby' => 'comment_date',
                        'order'   => 'DESC',
                );
                if ( $limit > 0 ) {
                        /* Over-fetch, because order notes and other types are dropped below. */
                        $args['number'] = max( 20, (int) $limit * 3 );
                }

                $out = array();
                foreach ( (array) get_comments( $args ) as $comment ) {
                        $type = (string) $comment->comment_type;
                        if ( '' !== $type && 'review' !== $type && 'comment' !== $type ) {
                                continue;
                        }
                        $out[] = $comment;
                        if ( $limit > 0 && count( $out ) >= (int) $limit ) {
                                break;
                        }
                }

                return $out;
        }

        /**
         * Review count + average for the title/rating chips.
         *
         * WooCommerce keeps both in the product lookup table; an import or a
         * migration can leave them at zero while the reviews are all there. When
         * that happens, count the comments we would actually render instead of
         * printing «۰ دیدگاه» over a list of reviews.
         *
         * @param WC_Product|null $product Product.
         * @return array{count:int,average:float}
         */
        protected function review_stats( $product ) {
                if ( ! $product ) {
                        return array( 'count' => 0, 'average' => 0.0 );
                }

                $count   = (int) $product->get_review_count();
                $average = (float) $product->get_average_rating();
                if ( $count > 0 ) {
                        return array( 'count' => $count, 'average' => $average );
                }

                $comments = $this->top_level_reviews( $product );
                if ( empty( $comments ) ) {
                        return array( 'count' => 0, 'average' => 0.0 );
                }

                $sum   = 0;
                $rated = 0;
                foreach ( $comments as $comment ) {
                        $rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
                        if ( $rating > 0 ) {
                                $sum += $rating;
                                $rated++;
                        }
                }

                return array(
                        'count'   => count( $comments ),
                        'average' => $rated > 0 ? round( $sum / $rated, 1 ) : 0.0,
                );
        }

        /**
         * Count of approved reviews, computed the same way the list is rendered
         * (WooCommerce's stored counter can lag behind an import).
         *
         * @param WC_Product|null $product Product.
         * @return int
         */
        protected function approved_reviews_count( $product ) {
                return count( $this->top_level_reviews( $product ) );
        }

        /**
         * Approved reviews only — replies are answers, not reviews.
         *
         * @param WC_Product|null $product Product.
         * @param string          $status  Comment status.
         * @return WP_Comment[]
         */
        protected function top_level_reviews( $product, $status = 'approve' ) {
                $out = array();
                foreach ( $this->review_comments( $product, 0, $status ) as $comment ) {
                        if ( 0 === (int) $comment->comment_parent ) {
                                $out[] = $comment;
                        }
                }
                return $out;
        }

        /**
         * Count of reviews waiting for moderation, for the empty-state message.
         *
         * @param WC_Product|null $product Product.
         * @return int
         */
        protected function pending_reviews_count( $product ) {
                return count( $this->review_comments( $product, 0, 'hold' ) );
        }

        protected function reviews_list( $product, $limit = 5 ) {
                if ( ! $product ) {
                        return array();
                }
                $out = array();
                foreach ( $this->review_comments( $product, $limit ) as $c ) {
                        $name = $c->comment_author;
                        $ini  = $this->initials( $name );
                        $out[] = array(
                                'name'     => $name,
                                'initials' => $ini,
                                'rating'   => (int) get_comment_meta( $c->comment_ID, 'rating', true ),
                                'text'     => wp_strip_all_tags( $c->comment_content ),
                                'verified' => wc_customer_bought_product( '', $c->comment_author_email, $product->get_id() ),
                        );
                }
                return $out;
        }

        /**
         * Two-letter avatar initials for a review author.
         *
         * @param string $name Display name.
         * @return string
         */
        protected function initials( $name ) {
                $parts = preg_split( '/\s+/u', trim( (string) $name ) );
                $ini   = '';
                foreach ( array_slice( is_array( $parts ) ? $parts : array(), 0, 2 ) as $part ) {
                        if ( '' === $part ) {
                                continue;
                        }
                        $ini .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1, 'UTF-8' ) : substr( $part, 0, 1 );
                }
                return $ini;
        }

        /**
         * Reviews are open for this product?
         *
         * @param WC_Product|null $product Product.
         * @return bool
         */
        protected function reviews_enabled( $product ) {
                if ( ! $product ) {
                        return false;
                }
                if ( 'yes' !== get_option( 'woocommerce_enable_reviews', 'yes' ) ) {
                        return false;
                }
                return comments_open( $product->get_id() );
        }

        /**
         * May the current visitor submit a review? (verified-buyer option)
         *
         * @param WC_Product|null $product Product.
         * @return bool
         */
        protected function review_form_allowed( $product ) {
                if ( ! $this->reviews_enabled( $product ) ) {
                        return false;
                }
                if ( 'yes' !== get_option( 'woocommerce_review_rating_verification_required', 'no' ) ) {
                        return true;
                }
                return wc_customer_bought_product( '', get_current_user_id(), $product->get_id() );
        }

        /**
         * Review cards markup shared by desktop tabs and mobile accordions.
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max reviews, 0 = all.
         * @return string
         */
        /**
         * Reviews with their replies, newest review first and replies oldest first.
         *
         * WooCommerce threads a shop's answer under the customer's review, but a
         * flat comment list printed the answer as a separate review — usually
         * above the review it answered, with its own avatar and no sign that it
         * was a reply. The tree keeps one card per review and nests the answers.
         *
         * @param WC_Product|null $product Product.
         * @param int             $limit   Max top-level reviews (0 = all).
         * @return array<int,array{comment:WP_Comment,replies:WP_Comment[]}>
         */
        protected function review_tree( $product, $limit = 0 ) {
                $all = $this->review_comments( $product, 0 );
                if ( empty( $all ) ) {
                        return array();
                }

                $by_id = array();
                foreach ( $all as $comment ) {
                        $by_id[ (int) $comment->comment_ID ] = $comment;
                }

                /* Attach every reply to the top-level review it belongs to. */
                $children = array();
                foreach ( $all as $comment ) {
                        $parent = (int) $comment->comment_parent;
                        if ( ! $parent ) {
                                continue;
                        }
                        $root = $parent;
                        $hops = 0;
                        while ( isset( $by_id[ $root ] ) && (int) $by_id[ $root ]->comment_parent > 0 && $hops < 20 ) {
                                $root = (int) $by_id[ $root ]->comment_parent;
                                $hops++;
                        }
                        $children[ $root ][] = $comment;
                }

                $out = array();
                foreach ( $all as $comment ) {
                        if ( (int) $comment->comment_parent > 0 ) {
                                continue;
                        }
                        $replies = isset( $children[ (int) $comment->comment_ID ] ) ? $children[ (int) $comment->comment_ID ] : array();
                        usort(
                                $replies,
                                static function ( $a, $b ) {
                                        return strcmp( (string) $a->comment_date_gmt, (string) $b->comment_date_gmt );
                                }
                        );
                        $out[] = array(
                                'comment' => $comment,
                                'replies' => $replies,
                        );
                        if ( $limit > 0 && count( $out ) >= $limit ) {
                                break;
                        }
                }

                return $out;
        }

        /**
         * Is this comment written by the shop team (admin / shop manager)?
         *
         * @param WP_Comment $comment Comment.
         * @return bool
         */
        protected function is_staff_comment( $comment ) {
                $user_id = (int) $comment->user_id;
                if ( $user_id <= 0 ) {
                        return false;
                }
                $user = get_userdata( $user_id );
                if ( ! $user || empty( $user->roles ) ) {
                        return false;
                }
                return (bool) array_intersect( array( 'administrator', 'shop_manager' ), (array) $user->roles );
        }

        /**
         * One review card or one nested reply row.
         *
         * @param WP_Comment $comment  Comment.
         * @param bool       $is_reply Reply row.
         * @param string     $inner    Extra markup printed inside the card (nested replies).
         * @return string
         */
        protected function review_card_html( $comment, $is_reply = false, $inner = '' ) {
                $name     = (string) $comment->comment_author;
                $initials = $this->initials( $name );
                $text     = wp_strip_all_tags( (string) $comment->comment_content );
                $rating   = max( 0, min( 5, (int) get_comment_meta( $comment->comment_ID, 'rating', true ) ) );
                $verified = ! $is_reply && wc_customer_bought_product( '', $comment->comment_author_email, (int) $comment->comment_post_ID );
                $staff    = $is_reply && $this->is_staff_comment( $comment );

                ob_start();
                ?>
                <div class="hsw-ptabs__<?php echo $is_reply ? 'rveply' : 'rvitem'; ?><?php echo $staff ? ' hsw-ptabs__rveply--staff' : ''; ?>">
                        <div class="hsw-ptabs__rvtop">
                                <div class="hsw-ptabs__rvwho">
                                        <span class="hsw-ptabs__rvav"><?php echo esc_html( $initials ); ?></span>
                                        <span class="hsw-ptabs__rvname"><?php echo esc_html( $name ); ?></span>
                                        <?php if ( $is_reply ) : ?>
                                                <span class="hsw-ptabs__rvtag"><?php echo esc_html( $staff ? __( 'پاسخ پشتیبانی', 'hamishop-elementor-widgets' ) : __( 'پاسخ', 'hamishop-elementor-widgets' ) ); ?></span>
                                        <?php elseif ( $verified ) : ?>
                                                <span class="hsw-ptabs__rvtag"><?php esc_html_e( 'خریدار این کالا', 'hamishop-elementor-widgets' ); ?></span>
                                        <?php endif; ?>
                                </div>
                                <?php if ( $rating > 0 ) : ?>
                                        <div class="hsw-ptabs__rvstars" aria-label="<?php echo esc_attr( sprintf( __( 'امتیاز %s از ۵', 'hamishop-elementor-widgets' ), HSW_Helpers::fa_num( $rating ) ) ); ?>">
                                                <?php for ( $star = 1; $star <= 5; $star++ ) : ?>
                                                        <?php echo HSW_Helpers::icon( 'star', $star <= $rating ? 'hsw-ic--fill' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() escapes internally. ?>
                                                <?php endfor; ?>
                                                <span class="hsw-ptabs__rvval"><?php echo esc_html( HSW_Helpers::fa_num( $rating ) . '.۰' ); ?></span>
                                        </div>
                                <?php endif; ?>
                        </div>
                        <p class="hsw-ptabs__rvtext"><?php echo esc_html( $text ); ?></p>
                        <?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by review_card_html(). ?>
                </div>
                <?php
                return (string) ob_get_clean();
        }

        protected function review_cards_html( $product, $limit = 0 ) {
                $tree = $this->review_tree( $product, $limit );
                if ( empty( $tree ) ) {
                        /*
                         * «هنوز دیدگاهی ثبت نشده» is the wrong sentence when the
                         * shop has reviews sitting in moderation: the owner then
                         * thinks the widget cannot show reviews at all.
                         */
                        if ( $this->pending_reviews_count( $product ) > 0 ) {
                                return '<p class="hsw-ptabs__rvtext">' . esc_html__( 'دیدگاه‌ها ثبت شده‌اند و در انتظار تأیید مدیر هستند.', 'hamishop-elementor-widgets' ) . '</p>';
                        }
                        return '<p class="hsw-ptabs__rvtext">' . esc_html__( 'هنوز دیدگاهی ثبت نشده است.', 'hamishop-elementor-widgets' ) . '</p>';
                }

                $out = '<div class="hsw-ptabs__rvlist">';
                foreach ( $tree as $node ) {
                        /*
                         * Replies go *inside* the review they answer: as siblings they
                         * read as two unrelated reviews that happen to be adjacent.
                         */
                        $replies = '';
                        if ( ! empty( $node['replies'] ) ) {
                                $replies = '<div class="hsw-ptabs__rveplies">';
                                foreach ( $node['replies'] as $reply ) {
                                        $replies .= $this->review_card_html( $reply, true );
                                }
                                $replies .= '</div>';
                        }
                        $out .= $this->review_card_html( $node['comment'], false, $replies );
                }
                $out .= '</div>';

                return $out;
        }

        /**
         * Native WordPress/WooCommerce comment form with a rating field.
         *
         * Uses `comment_form()` so the standard nonce, comment_post_ID and
         * WooCommerce rating validation keep working. Unique IDs let the same
         * product show the form in both the desktop tab and mobile accordion.
         *
         * @param WC_Product|null $product Product.
         * @param string          $suffix  Context suffix (tabs/mobile).
         * @return string
         */
        protected function review_form_html( $product, $suffix = 'tabs' ) {
                if ( ! $product ) {
                        return '';
                }
                if ( ! $this->reviews_enabled( $product ) ) {
                        return '<p class="hsw-review-closed">' . esc_html__( 'ثبت دیدگاه برای این محصول فعال نیست.', 'hamishop-elementor-widgets' ) . '</p>';
                }
                if ( ! $this->review_form_allowed( $product ) ) {
                        return '<p class="hsw-review-closed">' . esc_html__( 'فقط خریداران این محصول می‌توانند دیدگاه ثبت کنند.', 'hamishop-elementor-widgets' ) . '</p>';
                }

                static $seq = 0;
                $seq++;
                $suffix = preg_replace( '/[^a-z0-9_-]+/i', '-', (string) $suffix );
                $uid    = 'hsw-review-' . (int) $seq . ( $suffix ? '-' . strtolower( $suffix ) : '' );

                $comment_field = '';
                if ( function_exists( 'wc_review_ratings_enabled' ) && wc_review_ratings_enabled() ) {
                        $required = function_exists( 'wc_review_ratings_required' ) && wc_review_ratings_required();
                        /*
                         * Stars instead of a <select>. The inputs keep the exact
                         * `rating` name WooCommerce validates on submit, so only
                         * the presentation changes. DOM order is 1→5 and the row
                         * is row-reversed, which makes `~ label` light up the
                         * higher stars when one is hovered or checked.
                         */
                        $labels = array(
                                1 => __( 'خیلی ضعیف', 'hamishop-elementor-widgets' ),
                                2 => __( 'ضعیف', 'hamishop-elementor-widgets' ),
                                3 => __( 'متوسط', 'hamishop-elementor-widgets' ),
                                4 => __( 'خوب', 'hamishop-elementor-widgets' ),
                                5 => __( 'عالی', 'hamishop-elementor-widgets' ),
                        );

                        $comment_field .= '<fieldset class="comment-form-rating hsw-stars">';
                        $comment_field .= '<legend class="hsw-stars__legend">' . esc_html__( 'امتیاز شما', 'hamishop-elementor-widgets' ) . ( $required ? '&nbsp;<span class="required">*</span>' : '' ) . '</legend>';
                        $comment_field .= '<div class="hsw-stars__row">';
                        /* Descending DOM order + row-reverse: the highest star sits
                           on the left of the row, so `~ label` lights the lower
                           ones to its right — i.e. the fill grows from the right,
                           which is how Persian readers expect a rating to fill. */
                        foreach ( array_reverse( $labels, true ) as $value => $label ) {
                                $rid = $uid . '-rating-' . $value;
                                $comment_field .= '<input type="radio" name="rating" id="' . esc_attr( $rid ) . '" value="' . (int) $value . '"' . ( $required ? ' required' : '' ) . '>';
                                $comment_field .= '<label for="' . esc_attr( $rid ) . '" title="' . esc_attr( $label ) . '">'
                                        . HSW_Helpers::icon( 'star', '', true )
                                        . '<span class="hsw-stars__label">' . esc_html( $label ) . '</span>'
                                        . '</label>';
                        }
                        $comment_field .= '</div></fieldset>';
                }
                $comment_field .= '<p class="comment-form-comment"><label for="' . esc_attr( $uid . '-comment' ) . '">' . esc_html__( 'دیدگاه شما', 'hamishop-elementor-widgets' ) . '&nbsp;<span class="required">*</span></label>';
                $comment_field .= '<textarea id="' . esc_attr( $uid . '-comment' ) . '" name="comment" cols="45" rows="6" required></textarea></p>';

                $fields = array();
                if ( ! is_user_logged_in() ) {
                        $commenter = wp_get_current_commenter();
                        $fields    = array(
                                'author' => '<p class="comment-form-author"><label for="' . esc_attr( $uid . '-author' ) . '">' . esc_html__( 'نام', 'hamishop-elementor-widgets' ) . '&nbsp;<span class="required">*</span></label><input id="' . esc_attr( $uid . '-author' ) . '" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" autocomplete="name" required /></p>',
                                'email'  => '<p class="comment-form-email"><label for="' . esc_attr( $uid . '-email' ) . '">' . esc_html__( 'ایمیل', 'hamishop-elementor-widgets' ) . '&nbsp;<span class="required">*</span></label><input id="' . esc_attr( $uid . '-email' ) . '" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" autocomplete="email" required /></p>',
                        );
                }

                $account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
                $args        = array(
                        'id_form'              => $uid,
                        'class_form'           => 'hsw-review-form comment-form',
                        'id_submit'            => $uid . '-submit',
                        'class_submit'         => 'hsw-review-submit submit',
                        'title_reply'          => __( 'ثبت دیدگاه و امتیاز', 'hamishop-elementor-widgets' ),
                        'title_reply_before'   => '<h3 id="' . esc_attr( $uid . '-reply-title' ) . '" class="comment-reply-title hsw-review-form__title">',
                        'title_reply_after'    => '</h3>',
                        'cancel_reply_before'  => '',
                        'cancel_reply_after'   => '',
                        'comment_notes_before' => '',
                        'comment_notes_after'  => '',
                        'comment_field'        => $comment_field,
                        'fields'               => $fields,
                        'label_submit'         => __( 'ارسال دیدگاه', 'hamishop-elementor-widgets' ),
                        'logged_in_as'         => '',
                        'must_log_in'          => '<p class="must-log-in">' . sprintf( __( 'برای ثبت دیدگاه باید %1$sوارد حساب کاربری شوید%2$s.', 'hamishop-elementor-widgets' ), '<a href="' . esc_url( $account_url ) . '">', '</a>' ) . '</p>',
                        'format'               => 'html5',
                );

                ob_start();
                comment_form( apply_filters( 'woocommerce_product_review_comment_form_args', $args ), $product->get_id() );
                $html = (string) ob_get_clean();

                /* Core wrapper/input ids are hard-coded; make them unique per form. */
                $html = preg_replace( '/<div id="respond" class="comment-respond">/', '<div id="' . esc_attr( $uid . '-respond' ) . '" class="comment-respond hsw-review-respond">', $html, 1 );
                $html = preg_replace( '/<form\\b/', '<form data-hsw-ajax-url="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"', $html, 1 );
                if ( is_user_logged_in() && false === strpos( $html, 'name="hsw_comment_nonce"' ) ) {
                        $nonce_input = '<input type="hidden" name="hsw_comment_nonce" value="' . esc_attr( wp_create_nonce( 'hsw_submit_comment_' . (int) $product->get_id() ) ) . '">';
                        $html        = preg_replace( '/(<form\b[^>]*>)/i', '$1' . $nonce_input, $html, 1 );
                }
		$html = str_replace( array( "id='comment_post_ID'", 'id="comment_post_ID"' ), 'id="' . esc_attr( $uid . '-comment-post-id' ) . '"', $html );
                $html = str_replace( array( "id='comment_parent'", 'id="comment_parent"' ), 'id="' . esc_attr( $uid . '-comment-parent' ) . '"', $html );
                $html = str_replace( array( "id='cancel-comment-reply-link'", 'id="cancel-comment-reply-link"' ), 'id="' . esc_attr( $uid . '-cancel-comment-reply' ) . '"', $html );
                $html = str_replace( '_wp_unfiltered_html_comment_disabled', esc_attr( $uid . '-unfiltered-html-comment' ), $html );
                $html = str_replace( array( "id='wp-comment-cookies-consent'", 'id="wp-comment-cookies-consent"' ), 'id="' . esc_attr( $uid . '-cookies-consent' ) . '"', $html );
                $html = str_replace( array( "for='wp-comment-cookies-consent'", 'for="wp-comment-cookies-consent"' ), 'for="' . esc_attr( $uid . '-cookies-consent' ) . '"', $html );
                return $html;
        }

        /**
         * Product gallery image ids (main first).
         */
        protected function gallery_ids( $product ) {
                if ( ! $product ) {
                        return array();
                }
                $ids = array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() );

                /*
                 * A shop that uploads one photo per variation usually leaves the
                 * product gallery empty, so the carousel only held the featured
                 * image even though every colour had a picture. Append the
                 * variation photos (once each) so the thumbnails and the zoom
                 * viewer include them; the variation swap then shows the photo
                 * the visitor just picked from the same list.
                 */
                if ( $product->is_type( 'variable' ) ) {
                        foreach ( $product->get_children() as $child_id ) {
                                $own = (int) get_post_meta( $child_id, '_thumbnail_id', true );
                                if ( $own > 0 ) {
                                        $ids[] = $own;
                                }
                        }
                }

                $ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
                return $ids;
        }

        /**
         * Demo data replicating the supplied Samsung mock (editor preview only).
         */
        protected function demo() {
                $ph = HSW_URL . 'assets/img/placeholder.svg';
                return array(
                        'name'     => 'گوشی موبایل سامسونگ مدل Galaxy S24 Ultra 5G ظرفیت 256 گیگابایت',
                        'name_en'  => 'Samsung Galaxy S24 Ultra 5G Dual SIM 256GB',
                        'sku'      => 'DKP-98314',
                        'rating'   => '۴.۸',
                        'reviews'  => 142,
                        'recommend'=> '۸۹٪',
                        'in_stock' => true,
                        'sale'     => '۶۲,۹۹۰,۰۰۰',
                        'regular'  => '۶۷,۰۰۰,۰۰۰',
                        'save'     => '۴,۰۱۰,۰۰۰',
                        'discount' => 6,
                        'colors'   => array(
                                array( 'name' => 'تیتانیوم مشکی', 'hex' => '#202022' ),
                                array( 'name' => 'تیتانیوم خاکستری', 'hex' => '#706e6b' ),
                                array( 'name' => 'تیتانیوم کرم', 'hex' => '#e3decf' ),
                                array( 'name' => 'تیتانیوم بنفش', 'hex' => '#494554' ),
                        ),
                        'storages' => array( '۲۵۶ گیگابایت / ۱۲ گیگابایت رم', '۵۱۲ گیگابایت / ۱۲ گیگابایت رم', '۱ ترابایت / ۱۲ گیگابایت رم' ),
                        'features_d' => array(
                                'فناوری هوش مصنوعی پیشرفته Galaxy AI',
                                'فریم مقاوم تیتانیومی با گواهی IP68',
                                'دوربین اصلی ۲۰۰ مگاپیکسلی با زوم اوپتیکال',
                                'باتری ۵۰۰۰ میلی‌آمپر با شارژ سریع ۴۵ وات',
                        ),
                        'features_m' => array(
                                array( 'icon' => 'photo_camera', 'label' => 'دوربین اصلی', 'value' => '۲۰۰ مگاپیکسل' ),
                                array( 'icon' => 'memory', 'label' => 'تراشه پردازنده', 'value' => 'Snapdragon 8 Gen 3' ),
                                array( 'icon' => 'battery_charging_full', 'label' => 'ظرفیت باتری', 'value' => '۵۰۰۰ میلی‌آمپر' ),
                                array( 'icon' => 'edit', 'label' => 'لوازم جانبی', 'value' => 'قلم هوشمند S-Pen' ),
                        ),
                        'specs'    => array(
                                array( 'ابعاد و وزن', '۱۶۲.۳ × ۷۹ × ۸.۶ میلی‌متر / ۲۳۲ گرم با فریم تیتانیومی' ),
                                array( 'صفحه نمایش', '۶.۸ اینچ Dynamic LTPO AMOLED 2X با نرخ بروزرسانی ۱۲۰ هرتز' ),
                                array( 'پردازنده (CPU)', 'Qualcomm Snapdragon 8 Gen 3 for Galaxy (۴ نانومتری)' ),
                                array( 'سیستم دوربین', 'ماژول چهارگانه ۲۰۰ + ۵۰ + ۱۰ + ۱۲ مگاپیکسل' ),
                                array( 'باتری و درگاه شارژ', '۵۰۰۰ میلی‌آمپر ساعت، درگاه Type-C 3.2' ),
                        ),
                        'reviews_l' => array(
                                array( 'name' => 'محمدرضا رضایی', 'initials' => 'م‌ر', 'rating' => 5, 'text' => 'کیفیت ساخت تیتانیوم واقعاً حس متفاوتی داره. عملکرد باتری و کیفیت نمایشگر بدون بازتاب نور عالیه.', 'verified' => true ),
                                array( 'name' => 'نگار صادقی', 'initials' => 'ن‌ص', 'rating' => 4, 'text' => 'باتری به راحتی یک روز و نیم سنگین رو دوام میاره. سرعت پردازش هوش مصنوعی هم عالیه.', 'verified' => true ),
                        ),
                        'gallery'  => array( $ph, $ph, $ph, $ph ),
                );
        }

        /* =========================================================================
         *  SHARED CONTROLS
         * ====================================================================== */

        /**
         * Visibility override: auto (design default) / desktop / mobile.
         * Renders class hsw-vis-{value} on the root element.
         */
        protected function ctrl_visibility( $default = 'auto' ) {
                $this->add_control(
                        'vis',
                        array(
                                'label'   => __( 'نمایش در', 'hamishop-elementor-widgets' ),
                                'type'    => Controls_Manager::SELECT,
                                'default' => $default,
                                'options' => array(
                                        'auto'    => __( 'پیش‌فرض طرح', 'hamishop-elementor-widgets' ),
                                        'desktop' => __( 'فقط دسکتاپ', 'hamishop-elementor-widgets' ),
                                        'mobile'  => __( 'فقط موبایل', 'hamishop-elementor-widgets' ),
                                ),
                        )
                );
        }

        /**
         * Root classes for the widget (hsw-p + per-widget + visibility + font mode).
         */
        protected function root_class( $slug, $extra = '' ) {
                $s    = $this->effective_settings();
                $vis  = isset( $s['vis'] ) ? sanitize_html_class( $s['vis'] ) : 'auto';
                $cls  = 'hsw-p hsw-' . $slug . ' hsw-vis-' . $vis . $this->hsw_font_class();
                if ( $extra ) {
                        $cls .= ' ' . $extra;
                }
                return $cls;
        }

        /**
         * «درصد رضایت خریداران» — share of approved reviews rated 4★ or 5★.
         * Returns 0 when the product has no reviews (widget hides the chip).
         * Filterable: add_filter( 'hsw_recommend_percent', ... , 10, 2 ).
         */
        protected function recommend_percent( $product ) {
                if ( ! $product ) {
                        return 0;
                }
                $stats = $this->review_stats( $product );
                $total = (int) $stats['count'];
                if ( $total <= 0 ) {
                        return 0;
                }
                $positive = (int) get_comments(
                        array(
                                'post_id'    => $product->get_id(),
                                'status'     => 'approve',
                                'type__in'   => array( 'review', 'comment', '' ),
                                'count'      => true,
                                'meta_query' => array(
                                        array(
                                                'key'     => 'rating',
                                                'value'   => 4,
                                                'compare' => '>=',
                                                'type'    => 'NUMERIC',
                                        ),
                                ),
                        )
                );
                $percent = ( $positive > 0 ) ? (int) round( ( $positive / $total ) * 100 ) : 0;
                return (int) apply_filters( 'hsw_recommend_percent', $percent, $product );
        }

        /**
         * Box style controls: background, border color/width, radius, padding, shadow.
         */
        protected function ctrl_box( $id, $selector, $opts = array() ) {
                $opts = wp_parse_args( $opts, array( 'border' => true, 'shadow' => true, 'padding' => true, 'radius' => true ) );
                $this->add_control( $id . '_bg', array(
                        'label'     => __( 'پس‌زمینه', 'hamishop-elementor-widgets' ),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => array( $selector => 'background-color: {{VALUE}};' ),
                ) );
                if ( $opts['border'] ) {
                        $this->add_control( $id . '_bc', array(
                                'label'     => __( 'رنگ حاشیه', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( $selector => 'border-color: {{VALUE}};' ),
                        ) );
                        $this->add_responsive_control( $id . '_bw', array(
                                'label'     => __( 'ضخامت حاشیه', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::SLIDER,
                                'range'     => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
                                'selectors' => array( $selector => 'border-width: {{SIZE}}{{UNIT}};' ),
                        ) );
                }
                if ( $opts['radius'] ) {
                        $this->add_responsive_control( $id . '_radius', array(
                                'label'     => __( 'گردی گوشه‌ها', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::SLIDER,
                                'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
                                'selectors' => array( $selector => 'border-radius: {{SIZE}}{{UNIT}};' ),
                        ) );
                }
                if ( $opts['padding'] ) {
                        $this->add_responsive_control( $id . '_padding', array(
                                'label'      => __( 'پدینگ', 'hamishop-elementor-widgets' ),
                                'type'       => Controls_Manager::DIMENSIONS,
                                'size_units' => array( 'px' ),
                                'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
                        ) );
                }
                if ( $opts['shadow'] ) {
                        $this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
                                'name'     => $id . '_shadow',
                                'selector' => $selector,
                        ) );
                }
        }

        /**
         * Text style controls: typography group + color (+ optional hover color).
         */
        protected function ctrl_text( $id, $selector, $opts = array() ) {
                $opts = wp_parse_args( $opts, array( 'hover' => false, 'separator' => false ) );
                $args = array(
                        'name'     => $id . '_typo',
                        'label'    => __( 'تایپوگرافی', 'hamishop-elementor-widgets' ),
                        'selector' => $selector,
                );
                if ( $opts['separator'] ) {
                        $args['separator'] = 'before';
                }
                $this->add_group_control( Group_Control_Typography::get_type(), $args );
                $this->add_control( $id . '_c', array(
                        'label'     => __( 'رنگ متن', 'hamishop-elementor-widgets' ),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => array( $selector => 'color: {{VALUE}};' ),
                ) );
                if ( $opts['hover'] ) {
                        $this->add_control( $id . '_ch', array(
                                'label'     => __( 'رنگ متن (هاور)', 'hamishop-elementor-widgets' ),
                                'type'      => Controls_Manager::COLOR,
                                'selectors' => array( $selector . ':hover' => 'color: {{VALUE}};' ),
                        ) );
                }
        }

        /**
         * Icon controls: color + font size (for .hsw-ic spans).
         */
        protected function ctrl_icon( $id, $selector ) {
                $this->add_control( $id . '_c', array(
                        'label'     => __( 'رنگ آیکون', 'hamishop-elementor-widgets' ),
                        'type'      => Controls_Manager::COLOR,
                        /* The stylesheets pin several icon colours with !important. */
                        'selectors' => array( $selector => 'color: {{VALUE}} !important;' ),
                ) );
                $this->add_control( $id . '_s', array(
                        'label'     => __( 'اندازه آیکون', 'hamishop-elementor-widgets' ),
                        'type'      => Controls_Manager::SLIDER,
                        'range'     => array( 'px' => array( 'min' => 10, 'max' => 64 ) ),
                        'selectors' => array( $selector => 'font-size: {{SIZE}}{{UNIT}};' ),
                ) );
        }

        /**
         * Extended icon picker options for the product page widgets.
         */
        protected function product_icon_options() {
                return array_merge( HSW_Widget_Base::icon_options(), array(
                        'zoom_in'               => 'بزرگنمایی',
                        'verified'              => 'تأیید شده',
                        'assignment_return'     => 'بازگشت کالا',
                        'check_circle'          => 'تیک دایره',
                        'flash_on'              => 'برق (خرید سریع)',
                        'shield'                => 'سپر (گارانتی)',
                        'inventory_2'           => 'انبار',
                        'tune'                  => 'تنظیمات (مشخصات)',
                        'description'           => 'سند (بررسی)',
                        'rate_review'           => 'دیدگاه',
                        'category'              => 'دسته‌ها',
                        'person'                => 'کاربر',
                        'expand_more'           => 'باز شدن',
                        'photo_camera'          => 'دوربین',
                        'memory'                => 'تراشه',
                        'battery_charging_full' => 'باتری',
                        'edit'                  => 'قلم / ویرایش',
                        'security'              => 'امنیت',
                        'home'                  => 'خانه',
                        'share'                 => 'اشتراک‌گذاری',
                        'search'                => 'جستجو',
                        'storefront'            => 'فروشگاه',
                        'workspace_premium'     => 'گواهی کیفیت',
                        'support_agent'         => 'پشتیبانی',
                        'payments'              => 'پرداخت',
                        'redeem'                => 'هدیه',
                        'discount'              => 'تخفیف',
                        'thumb_up'              => 'پیشنهاد',
                ) );
        }
}
