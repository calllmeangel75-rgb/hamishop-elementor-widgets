# Release Notes — v1.11.320 (2026-11-26)

## Fixed — the minimum-order block went stale on the checkout

- The checkout summary is patched in place: switching the shipping rate or applying/removing a coupon rewrites the numbers (`patchTotals()`) and never re-renders the page. The rule's note and the `data-hsw-stock-error` guard were therefore only right on the first render — a basket that fell below the floor after the rate change kept its enabled «ادامه و ورود به مرحله پرداخت».
- `includes/class-hsw-checkout-rest.php` — `choose_shipping()` and `coupon()` now return `min_order`: the same `HSW_Min_Order::current_error()` that `ajax_check_cart_stock()` answers with. No new endpoint, no extra request, and `''` while the feature is off.
- `assets/js/hsw-checkout.js` — `applyMinOrder()` writes that message into the note and the CTA guard, removes them when the basket passes, and only clears a block it wrote itself (`data-hsw-min-order`), so a stock error — which shares the same attribute — is never wiped. `hsw-checkout.min.js` rebuilt.
- `widgets/class-hsw-widget-checkout-summary.php` — the rendered note and CTA carry `data-hsw-min-order` when the block comes from the rule (not from a stock error).

## Not changed

- The cart page: its quantity steppers and coupon form are ordinary form posts, so the page is re-rendered with the correct state on every change — nothing to patch in place.
- The 409 response shape, its error order (stock errors first), the stock-error behaviour and the `hsw_check_cart_stock` endpoint.