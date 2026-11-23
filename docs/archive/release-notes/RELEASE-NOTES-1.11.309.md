# HamiShop Elementor Widgets 1.11.309

تاریخ انتشار: 2026-11-23

## خلاصه

- **رفع خطای «شماره موبایل معتبر نیست.» در صفحهٔ پرداخت (`/payment/`):**
  1. **علت اصلی:** دکمهٔ «پرداخت و تکمیل سفارش» در صفحهٔ `/payment/` یک درخواست JSON به اندپوینت REST (`/wp-json/hsw/v1/checkout/complete`) ارسال می‌کند. در درخواست‌های JSON، آرایهٔ سراسری `$_POST` در PHP خالی است؛ بنابراین وقتی هوک `do_action( 'woocommerce_checkout_process' )` یا متد درگاه پرداخت اجرا می‌شد، افزونه‌های جانبی (مثل ووکامرس فارسی، افزونه‌های پیامک، دیجیتس یا درگاه پرداخت) که مستقیم `$_POST['billing_phone']` را چک می‌کنند، مقدار خالی می‌دیدند و خطای `شماره موبایل معتبر نیست.` برمی‌گرداندند.
  2. **علت دوم:** در `order_data()` اگر شماره در `shipping_phone` یا در متای لاگین موبایل (`_hsw_auth_phone`، `digits_phone`، `mobile` یا `user_login` موبایلی) ذخیره شده بود، برای سبدهای فیزیکی به `billing_phone` کپی نمی‌شد یا پیش‌شمارهٔ `+98` و ارقام فارسی به فرمت ۱۱ رقمی انگلیسی `09xxxxxxxxx` تبدیل نمی‌شد.
  3. **راه‌حل اعمال‌شده:**
     - متد `HSW_Checkout_Rest::resolve_customer_phone()` شماره موبایل مشتری را از `billing_phone`، `shipping_phone`، شمارهٔ تأییدشدهٔ لاگین (`_hsw_auth_phone`)، متاهای رایج افزونه‌های OTP/پیامک و نام کاربری موبایلی (`user_login`) استخراج و با `normalize_phone()` به فرمت استاندارد انگلیسی `09xxxxxxxxx` تبدیل می‌کند.
     - متد `HSW_Checkout_Complete::seed_post_globals_for_hooks()` پیش از اجرای `validate()`، `woocommerce_checkout_process` و `process_payment()` درگاه (هم در سفارش جدید و هم در سفارش در انتظار پرداخت `pay_awaiting_order`)، مقادیر `$_POST` و `$_REQUEST` (`billing_phone`، `shipping_phone`، `billing_mobile`، `mobile`، `phone` و سایر فیلدهای صورتحساب) را پر می‌کند.
