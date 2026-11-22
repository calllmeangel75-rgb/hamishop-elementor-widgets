# HamiShop Elementor Widgets — Release 1.11.305

Two live-shop bug fixes in the product purchase box and cart quantity handling:

## 1) Inline purchase mode («کنار دکمهٔ خرید») layout after adding to cart

In `buy_mode = 'inline'` (`.hsw-ppurch--buy-inline`), the quantity picker and the «خرید آنلاین» button
share one flex row in both cart states. Once the product entered the cart (`.is-not-in-cart` removed),
`.hsw-ppurch:not(.is-not-in-cart) .hsw-ppurch__qty--inline` applied `width: 100%`, and because
`.hsw-ppurch.hsw-ppurch--buy-inline .hsw-ppurch__qty--inline` set `flex: 0 0 auto` without resetting
`width: auto !important`, the stepper expanded to 100% of the row and pushed the «خرید آنلاین» button
outside the left border of the purchase card.

- The `.hsw-ppurch:not(.is-not-in-cart)` swap rules are now scoped to `:not(.hsw-ppurch--buy-inline)`.
- `.hsw-ppurch--buy-inline .hsw-ppurch__qty--inline` explicitly enforces `width: auto !important; flex: 0 0 auto !important;`.
- In `hsw-product.js`, the inline picker stays a local "how many to add" control (`commitQty` does not
  fire `pushQty` in inline mode, and `addToCart` increments `beforeQty + addQty` without overwriting the
  local picker with the cumulative cart quantity).

## 2) Out-of-stock item locked inside a customer's cart

When a customer added a product to the cart and the admin subsequently marked that product out of stock,
every action on that line in the header cart drawer and product page stepper called
`HSW_Cart_Actions::ajax_set_qty()` (`/?wc-ajax=hsw_set_qty`), which checked `if ( ! $in_stock )` before
checking whether the customer was removing (`$quantity <= 0`) or decreasing (`$quantity < $current_qty`)
the line. Both the bin button and the minus button received HTTP 409 («این محصول موجود نیست.»), leaving
the item locked in the cart until the product was marked back in stock.

- `ajax_set_qty()` now processes removals (`$quantity <= 0`) and reductions (`$quantity < $current_qty`)
  before the out-of-stock guard, so an out-of-stock item in the cart can always be reduced or deleted.
- On the `/cart/` page (`HSW_Cart_Base::item_data()`), an out-of-stock item's `max` is capped at its
  current cart quantity so it can be reduced or deleted but not increased.
- `hsw-product.js` now parses Persian digits on initial stepper boot via `toLatin()`, routes `pushQty`
  error messages through `window.HSWFeedback.toast`, and rolls the stepper back to the server's cart
  quantity when an increase is refused.
