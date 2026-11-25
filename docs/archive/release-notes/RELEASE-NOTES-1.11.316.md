# Release Notes — v1.11.316 (2026-11-25)

## Search Pagination `#038;post_type=product` Fix, OOS `disabled` Button & Neutral Header-GC Hint

### Changes
1. **Product Search & Filtered Archive Pagination (`includes/class-hsw-pagination.php`, `widgets/class-hsw-widget-archive-pagination.php`):**
   - Replaced `esc_url( get_pagenum_link( 999999999 ) )` with `esc_url_raw( remove_query_arg( 'add-to-cart', get_pagenum_link( 999999999, false ) ) )` so WordPress `paginate_links()` parses raw `&` query separators instead of splitting `&#038;post_type=product` into a broken `#038;post_type` key/fragment on page 2+.
   - Decoded HTML entities before single `esc_url()` in `HSW_Pagination::arrow()` and `HSW_Pagination::number()`, updated click navigation to `a.href`, and removed dead unused `paginate_links()` code in `HSW_Widget_Archive_Pagination`.
2. **Out-of-Stock Purchase Button `disabled` State (`widgets/class-hsw-widget-product-purchase.php`, `widgets/class-hsw-widget-product-sticky.php`, `assets/js/hsw-product.js`):**
   - Added native `disabled` alongside `aria-disabled="true"` on `.hsw-ppurch__cart` and `.hsw-psticky__cart` when a product is out of stock on initial load, unhid `<p class="hsw-ppurch__oos">` immediately, and synced `btn.disabled` + `aria-disabled` across variation switches in `hsw-product.js`.
3. **Neutral Brand Example in Header GC (`widgets/class-hsw-widget-header-gc.php`, `languages/hamishop-elementor-widgets.pot`):**
   - Updated the Elementor description example on `brand_en` from `GILACLICK` to `HAMISHOP` and regenerated `languages/hamishop-elementor-widgets.pot`.
