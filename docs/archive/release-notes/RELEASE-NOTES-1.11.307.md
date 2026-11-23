# HamiShop Elementor Widgets 1.11.307

تاریخ انتشار: 2026-11-23

## خلاصه

این نسخه هشدارهای **Lighthouse Performance (`Improve image delivery` و `Image elements do not have explicit width and height`)** و **Lighthouse Accessibility** در صفحهٔ محصول را برطرف می‌کند:

1. **واکنش‌گرا شدن تصویر اصلی گالری محصول (`.hsw-pgal__img`) و بندانگشتی‌ها:**
   - تصویر اول گالری در `HSW_Widget_Product_Gallery` اکنون با `wp_get_attachment_image()`، ویژگی‌های `srcset`، `sizes="(max-width: 480px) 170px, 300px"` و `width`/`height` صریح (به‌همراه `loading="eager" fetchpriority="high" class="hsw-pgal__img skip-lazy" data-no-lazy="1"`) رندر می‌شود تا در موبایل و نمایشگرهای 1x سایز `300w` انتخاب شود و در نمایشگرهای Retina سایز `600w` بارگذاری گردد.
   - بندانگشتی‌های گالری از سایز `woocommerce_gallery_thumbnail` (`100x100`) استفاده می‌کنند.
   - در `hsw-product.js` هنگام کلیک روی بندانگشتی‌ها یا تغییر تنوع محصول، `srcset` و `sizes` تصویر قبلی پاک می‌شوند تا تصویر جدید بلافاصله نمایش داده شود و لایت‌باکس زوم همیشه آدرس اصلی `data-hsw-main` را باز کند.
2. **رفع موارد Accessibility لایت‌هاوس در صفحهٔ محصول و هدر:**
   - افزودن `id="content" role="main" tabindex="-1"` به کانتینر ویجت جامع صفحهٔ محصول (`HSW_Widget_Product_Page`).
   - اصلاح تگ عنوان موبایل (`.hsw-ptitle__h2`) به `<div role="heading" aria-level="1">` و عنوان ویژگی‌های موبایل (`.hsw-pfeat__mtitle`) به `<h2>` برای رعایت ترتیب استاندارد هدینگ‌ها.
   - حذف `alt` تکراری از لوگوی هدر (`.hsw-hd__logoimg`) و تصویر کارت‌های محصولات مرتبط (`.hsw-prel__media`) و افزودن `width`/`height` و `srcset` به تصاویر محصولات مرتبط.
