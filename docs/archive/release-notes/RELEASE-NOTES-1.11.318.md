# Release Notes — v1.11.318 (2026-11-26)

## Minimum order amount (new, off by default)

- `includes/class-hsw-min-order.php` (new) — `HSW_Min_Order`: the rule, its settings, the per-customer override and the message. Enforced through `woocommerce_check_cart_items`; nothing loads while the switch is off.
- `includes/class-hsw-plugin.php` — loads the class only when `hsw_min_order['enabled']` is `yes`, next to the free-shipping module.
- `includes/class-hsw-widget-manager.php` — registers the `hsw_min_order` option and the four rows in HamiShop ← کنترل ویجت‌ها ← «ارسال رایگان» (switch, amount, «احتساب هزینهٔ ارسال», «احتساب پس از کسر کد تخفیف»), with the dependent rows dimmed while the switch is off.
- `includes/class-hsw-cart-actions.php` — `ajax_check_cart_stock()` appends the message after the stock errors in the same 409 response.
- `uninstall.php` — deletes the `hsw_min_order` option and the `hsw_min_order_amount` user meta (stored without the leading underscore, so the `\_hsw\_%` sweep did not cover it).

Where to enable: HamiShop ← کنترل ویجت‌ها ← گروه «ارسال رایگان». If an older snippet still enforces a minimum in `hello-child/functions.php`, disable it by hand — otherwise both rules run.

## Fixed — shipping cost that was not calculated yet

- With «احتساب هزینهٔ ارسال» on and no chosen/calculated rate, the tick used to add 0 and compare the basket without delivery, blocking customers who would pass. The rule now classifies the shipping row with `HSW_Shipping_State::for_cart()` and only compares once the cost is known: `pending`/`unavailable` return no error (the checkout decides), `none` is 0, `amount` is the calculated cost, and `free` uses the chosen rate's own cost so a fallback rate picked in the REST complete route is still counted.
