# HamiShop Elementor Widgets — Release 1.11.306

Live out-of-stock warnings and checkout step guards when a cart item goes out of stock:

## Live stock check & warning across Cart Drawer, `/cart/`, and `/checkout/`

- **`HSW_Cart_Actions::cart_stock_errors()` & `/?wc-ajax=hsw_check_cart_stock`:** Queries the live database state (`clean_post_cache` + `wc_get_product`) for every cart line so an item marked out of stock in `wp-admin` while already in a visitor's cart is detected immediately without relying on stale session objects.
- **Header Cart Drawer (`HSW_Cart_Drawer` + `hsw-header.js`):** Badges out-of-stock items in red («این محصول در حال حاضر موجود نیست»), shows a live error toast when the drawer opens or refreshes, and blocks «ثبت سفارش و پرداخت» with the error toast until the item is removed.
- **Cart Page (`HSW_Widget_Cart_Page`, `HSW_Widget_Cart_Items`, `HSW_Widget_Cart_Summary`, `hsw-cart.js`):** Prints the WooCommerce error notice at the top of `/cart/`, renders an inline red alert on the item row, shows a live toast on load, and checks `/?wc-ajax=hsw_check_cart_stock` live when clicking «تکمیل سفارش و ثبت آدرس» so the visitor is warned in place and cannot advance to `/checkout/` even if the product went out of stock after `/cart/` was loaded.
- **Checkout Page (`HSW_Widget_Checkout_Page`, `HSW_Widget_Checkout_Items`, `HSW_Widget_Checkout_Summary`, `hsw-checkout.js`):** Prints top error notices, badges out-of-stock parcel items, and checks `/?wc-ajax=hsw_check_cart_stock` live before advancing to the payment step.
