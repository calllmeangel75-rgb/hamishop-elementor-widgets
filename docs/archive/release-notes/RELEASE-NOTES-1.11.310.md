# HamiShop Elementor Widgets 1.11.310

تاریخ انتشار: 2026-11-23

## خلاصه

اصلاحات سئو تصاویر، دسترسی‌پذیری (Lighthouse Accessibility) و عملکرد بر اساس ممیزی سایت لایو:

1. **خواندن `alt` از متای رسانه (`_wp_attachment_image_alt`) با fallback مناسب:**
   - **گالری محصول** (`widgets/class-hsw-widget-product-gallery.php`): تصویر اصلی و تمام بندانگشتی‌های گالری اکنون `alt` را از `_wp_attachment_image_alt` می‌خوانند و در صورت خالی بودن از عنوان محصول استفاده می‌کنند.
   - **محصولات مرتبط** (`widgets/class-hsw-widget-product-related.php`): تصاویر کارت‌های محصولات مرتبط اکنون `alt` را از `_wp_attachment_image_alt` می‌خوانند و در صورت خالی بودن از نام محصول مرتبط استفاده می‌کنند.
   - **لوگوی هدر** (`includes/class-hsw-header-base.php`): تصویر لوگوی دسکتاپ و موبایل اکنون `alt` را از `_wp_attachment_image_alt` می‌خواند و در صورت خالی بودن به نام برند/سایت برمی‌گردد.
2. **رفع تداخل Landmark در صفحهٔ محصول و پنل‌های کشویی:**
   - **صفحه کامل محصول** (`widgets/class-hsw-widget-product-page.php`): حذف `role="main"` از `div` داخلی (حفظ `id="content" tabindex="-1"` برای skip-link) تا با تگ `<main>` قالب یا Elementor Theme Builder تداخل تودرتو ایجاد نکند.
   - **منوی کشویی موبایل و سبد کشویی** (`includes/class-hsw-header-base.php` و `includes/class-hsw-cart-drawer.php`): تغییر تگ `<aside role="dialog">` به `<div role="dialog">` در `.hsw-hd__drawerpanel` و `.hsw-hd__cartpanel`.
3. **بهینه‌سازی لوگوی هدر، کنتراست جستجو و پرلود هوشمند فونت:**
   - **لوگوی هدر** (`includes/class-hsw-header-base.php`): ارسال ابعاد واقعی لوگو (`array(44, 44)` برای لوگوی مربعی ۴۴px و مقیاس‌دار برای لوگوهای عریض)، `sizes="44px"`، `'fetchpriority' => false` و `decoding="async"`.
   - **کنتراست انتخاب‌گر دستهٔ جستجو** (`assets/css/hsw-header.css`): رنگ `#1E222A` روی پس‌زمینهٔ `#FFFFFF` برای `.hsw-hd__searchselect` و گزینه‌های آن.
   - **پرلود هوشمند فونت** (`includes/class-hsw-assets.php`): اگر فونت انتخابی در «HamiShop ← پالت رنگی» وزیرمتن نباشد (مثلاً یکان‌بخ)، پرلود بلااستفادهٔ `vazirmatn.woff2` به‌صورت خودکار غیرفعال می‌شود (فیلتر `hsw_preload_font` همچنان حفظ شده است).
