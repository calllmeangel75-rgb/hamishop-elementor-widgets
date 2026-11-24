# HamiShop Elementor Widgets 1.11.312

تاریخ انتشار: 2026-11-24

## خلاصه

بهینه‌سازی کامل ویجت نوشتهٔ تکی (`hsw-post-page`، `hsw-post.js` و `hsw-post.css`) برای رسیدن به **Lighthouse Accessibility 100**، **CLS = 0** و سئو/E-E-A-T استاندارد:

1. **لندمارک `<main>` و Skip Link (`widgets/class-hsw-widget-post-page.php`):**
   - تبدیل تگ بیرونی ویجت در فرانت‌اند از `<div class="hsw-pp ...">` به `<main id="content" tabindex="-1" class="hsw-pp ...">...</main>` (بدون `role="main"` اضافه، و حفظ `<div>` در حالت پیش‌نمایش ویرایشگر).
2. **تصویر شاخص هیرو و تصاویر مقالات مرتبط/سایدبار:**
   - افزودن `decoding="sync"`، `sizes="(max-width: 767px) calc(100vw - 32px), 750px"`، `skip-lazy`، `data-no-lazy="1"` و fallback `alt` از `_wp_attachment_image_alt` به `get_the_title()` روی `img.hsw-pp__heroimg`.
   - افزودن fallback `alt` (متای تصویر ← عنوان مقاله)، `loading="lazy"`، `decoding="async"` و `sizes` دقیق روی تصاویر مقالات مرتبط (`.hsw-pp__relimg`) و پربحث‌ترین مقالات سایدبار (`.hsw-pp__popimg`).
3. **آواتار نویسنده (رفع CLS = 0.015 دسکتاپ) و E-E-A-T:**
   - افزودن `skip-lazy`، `data-no-lazy="1"`، `loading="eager"`، `decoding="async"` و `alt` معنادار (نام نویسنده) روی `.hsw-pp__avatar` و تثبیت ابعاد با `aspect-ratio: 1 / 1; flex-shrink: 0; display: block;` در `hsw-post.css`.
   - تبدیل `<h3>` تزئینی نام نویسنده در باکس نویسنده و سایدبار به `<div>` لینک‌شده به آرشیو نویسنده (`get_author_posts_url()`) و لینک‌دار کردن نام نویسنده در متای بالای مقاله.
4. **بهداشت تاریخ با `<time datetime>` میلادی استاندارد:**
   - چاپ تاریخ انتشار داخل `<time datetime="ISO-8601">` از طریق `get_post_datetime()->format(DATE_ATOM)` (هرگز سال شمسی در `datetime` نمی‌رود).
   - نمایش تاریخ «به‌روزرسانی:» همراه با `<time datetime="ISO-8601">` در صورت گذشت بیش از ۲۴ ساعت (`modified > published + 86400`).
5. **نوار پیشرفت GPU-Composited و کنتراست `.hsw-pp__seclink`:**
   - تغییر مقدار اولیه و آپدیت جاوااسکریپت `.hsw-pp__progress > span` از `width` به `transform: scaleX()` (`width: 100%; transform-origin: right center; will-change: transform;`) برای حذف خطای `Avoid non-composited animations`.
   - تیره‌تر کردن رنگ پیش‌فرض `.hsw-pp__seclink` به `#3d4250` برای پاس کردن کنتراست WCAG AAA در موبایل و دسکتاپ.
