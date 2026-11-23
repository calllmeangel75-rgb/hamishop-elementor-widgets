# HamiShop Elementor Widgets 1.11.311

تاریخ انتشار: 2026-11-23

## خلاصه

اصلاحات سئو آرشیو، رفع باگ مودال راهنما در موبایل، بهینه‌سازی LCP گرید آرشیو و حذف Forced Reflow هدر:

1. **رفع باگ نامرئی شدن مودال «راهنما» در موبایل (`hsw-archive.css` و `hsw-archive.js`):**
   - افزودن `.hsw-agd.hsw-vis-auto, .hsw-cp__guide.hsw-vis-auto { content-visibility: visible !important; }` و پاک‌سازی `content-visibility: auto` والد هنگام باز شدن مودال در `openSheet()`.
2. **تکمیل ARIA و `<details><summary>` بومی در مودال راهنما (`widgets/class-hsw-widget-archive-guide.php`):**
   - افزودن `role="dialog" aria-modal="true" aria-labelledby="hsw-guide-modal-title"` روی `.hsw-agd__modal` و `id="hsw-guide-modal-title"` روی عنوان مودال.
   - تبدیل سوالات متداول موبایل (`.hsw-agd__mfaq`) به `<details><summary>` بومی HTML (کوتاه‌تر، خواناتر و ۱۰۰٪ سازگار با صفحه‌خوان و کیبورد بدون JS اضافه).
3. **جلوگیری از تکرار محتوا و اسکیمای `FAQPage` در صفحات `/page/2/` به بعد (`class-hsw-widget-archive-guide.php`، `class-hsw-widget-archive-page.php`، `class-hsw-widget-archive-header.php`):**
   - محدود کردن توضیحات آرشیو، باکس راهنما/FAQ، اسکیمای `FAQPage` و دکمهٔ موبایل «راهنما» به صفحهٔ اول با شرط `! is_paged()` (در حالت پیش‌نمایش ویرایشگر `is_demo()` همچنان نمایش داده می‌شوند).
4. **کنتراست استاندارد WCAG AAA در آرشیو (`assets/css/hsw-archive.css`):**
   - تیره‌تر کردن `--hswa-soft-aa` به `#4a505c` و اعمال آن روی `.hsw-af__plabel`، `.hsw-af__unit`، `.hsw-agd__a`، `.hsw-agd__mtext` و `.hsw-agd__mfaq span`.
5. **بهینه‌سازی LCP گرید آرشیو، بارگذاری تصویر هاور فقط هنگام هاور واقعی و Preload خودکار کارت اول:**
   - در `widgets/class-hsw-widget-archive-grid.php`:
     - کارت ۱ (`idx === 0`): `skip-lazy`، `loading="eager"`، `fetchpriority="high"`، `decoding="sync"`، `data-no-lazy="1"`.
     - کارت ۲ (`idx === 1`): `skip-lazy`، `loading="eager"`، `fetchpriority="auto"`، `decoding="async"`، `data-no-lazy="1"`.
     - کارت ۳ به بعد: `loading="lazy"`.
     - تصویر دوم هاور (`img.hsw-ag__img2`): دارای `sizes="(max-width: 767px) calc(50vw - 42px), 196px"` و تزریق `src`/`srcset` فقط در اولین `pointerenter`/`focusin` روی دستگاه‌های `(hover: hover) and (pointer: fine)` (صفر کیلوبایت بار اضافه در موبایل و لود اولیه).
   - در `includes/class-hsw-optimizer.php`: افزودن `preload_archive_lcp()` روی `wp_head` (قابل کنترل با فیلتر `hsw_preload_archive_lcp`) برای Preload خودکار تصویر کارت اول آرشیو با صفر کوئری اضافه.
6. **حذف Forced Reflow در `assets/js/hsw-header.js`:**
   - یکجا کردن تمام خوانش‌های هندسه DOM (`offsetHeight`، `getBoundingClientRect()` و `clientWidth`) قبل از نوشتن استایل‌ها و اجرای `pin()`/`sync()` داخل `requestAnimationFrame`.
