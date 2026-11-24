# Release Notes — v1.11.313 (2026-11-24)

## Blog Archive: Desktop Search Box Fix, Lighthouse 100, Agentic Browsing 3/3 & CLS = 0

### PHP Changes (6 files)
- **`includes/class-hsw-blog-base.php`**:
  - Extended `post_image( $post, $size = 'medium_large', $priority = false, $sizes = '' )` with responsive `sizes`, `decoding="sync"` + `skip-lazy` + `data-no-lazy="1"` on LCP (`decoding="async"` on non-LCP), and `_wp_attachment_image_alt` → `get_the_title()` fallback.
  - Added `post_iso_date( $post )` using `get_post_datetime()->format( DATE_ATOM )` so `<time datetime="...">` is always Gregorian ISO-8601.
- **`widgets/class-hsw-widget-blog-page.php`**:
  - Added `wrapper_tag` SELECT control in `sec_layout` (`main` default emitting `<main id="content" tabindex="-1">` on frontend, or `div` for themes that already output `<main>`).
  - Skipped rendering the `.hsw-cp--blog__wide` featured article wrapper when `?blog_s=` is non-empty or `?blog_page >= 2`.
- **`widgets/class-hsw-widget-blog-hero.php`**:
  - Made `<h1>` dynamic on `is_category()`, `is_tag()`, and `is_author()`, while preserving the widget's configured title on `/blog/` and editor preview.
  - Added `.hsw-bhero__stat-l` class on stat labels.
- **`widgets/class-hsw-widget-blog-featured.php`**:
  - Exclusive `fetchpriority="high"` + responsive `sizes` (`(max-width: 767px) calc(100vw - 32px), (max-width: 1023px) 52vw, 58vw`) + `<time datetime="DATE_ATOM">`.
- **`widgets/class-hsw-widget-blog-grid.php`**:
  - Injected `aria-label="صفحه قبلی"` and `aria-label="صفحه بعدی"` on pagination `prev`/`next` links (resolving mobile `link-name` and Agentic Browsing 3/3).
  - Removed duplicate `fetchpriority="high"` from grid card `#1` whenever the featured article is active on page 1 without search; added responsive card `sizes` and `<time datetime="DATE_ATOM">`.
- **`widgets/class-hsw-widget-blog-popular.php`**:
  - Changed `<h3 class="hsw-bpop__title">` to `<div class="hsw-bpop__title">`.

### CSS Changes (`assets/css/hsw-blog.css` → `hsw-blog.min.css`)
- **Fixed squished desktop search box**: `.hsw-bhero__aside` now uses `flex-direction: column; align-items: stretch; gap: 14px;` and `.hsw-bhero__search` has `width: 100%; max-width: 480px; border: 1.5px solid #cbd5e1;` + `:focus-within` highlight.
- **WCAG AA contrast on buttons, badge & Hero secondary text**: Switched `.hsw-bhero__search button` and `.hsw-bfeat__badge` from `#fc593a` to `var(--hswb-primary)` (hover `var(--hswb-navy)`); darkened Hero secondary text via `--hswb-hero-muted: #475569` (preserving `#d0d7e6` inside dark `.hsw-bhero`).
- **Featured media CLS = 0**: Locked `.hsw-bfeat__media` to `aspect-ratio: 3 / 2` across mobile and desktop.
