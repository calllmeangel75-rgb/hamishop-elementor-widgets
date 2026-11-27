# Release Notes — v1.11.319 (2026-11-26)

## Fixed — the minimum-order message never reached the cart page

- The HSW cart and checkout templates never run `woocommerce_check_cart_items`, so the rule only spoke on the final click (the 409 from `hsw_check_cart_stock`) and the «تکمیل سفارش» / «ادامه و ورود به مرحله پرداخت» buttons stayed active.
- `widgets/class-hsw-widget-cart-summary.php`, `widgets/class-hsw-widget-checkout-summary.php` — both summaries now ask `HSW_Min_Order::current_error()`, the same helper `ajax_check_cart_stock()` answers with, and append its message to the stock-error slot they already render: the same red note (`.hsw-csummary__oos-note` / `.hsw-cksum__note--warn`) and the same `data-hsw-stock-error` attribute that `hsw-cart.js` / `hsw-checkout.js` already read to toast the message on load and stop the button.
- No new endpoint, no new request, no new query: the totals and the shipping row are already calculated when the line runs, and with the switch off the class is not loaded, so neither block executes.
- Unchanged on purpose: the 409 response shape, its error order (stock errors first), the stock-error behaviour, `hsw-cart.js` / `hsw-checkout.js` and their `.min.js` files.

## Upgrade notes

- Same feature, same settings, same option: nothing to reconfigure. The 1.11.318 notes stay valid; this release only makes the rule visible before the payment click.