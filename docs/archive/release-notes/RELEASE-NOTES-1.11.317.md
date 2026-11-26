# Release Notes — v1.11.317 (2026-11-26)

## Checkout: re-validate cart rules when paying an awaiting order

- `includes/class-hsw-checkout-complete.php` — `pay_awaiting_order()` runs `check_cart_items` (via `collect_notices()`) when the cart is not empty, and returns `WP_Error( 'hsw_checkout_validation', ..., 400 )` on failure (max 3 messages). This closes a bypass of minimum-order and stock rules when a pending order with the same cart hash exists.
- Empty carts (wallet top-up, retry from My Orders) are unchanged.
