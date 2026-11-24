# Release Notes — v1.11.315 (2026-11-25)

## Multi-Site Security, Cache, Accessibility & UX Hardening

### P0 Security & Cache Fixes
- **Comment / Review Submission CSRF & Rate Limiting** (`includes/class-hsw-plugin.php`, `includes/class-hsw-product-base.php`, `widgets/class-hsw-widget-post-page.php`):
  - Enforced CSRF nonce (`hsw_comment_nonce`, `X-WP-Nonce`, or `_wp_unfiltered_html_comment`) when `is_user_logged_in()`, with automatic hidden field injection on comment/review forms (leaving guest full-page cache compatibility intact).
  - Added Same-Origin (`Sec-Fetch-Site` / `Origin`) validation for all comment requests and `HSW_Throttle::hit()` per-IP rate limiting for non-moderators.
- **CSPRNG for All OTP & Verification Codes** (`includes/class-hsw-account-auth.php`, `includes/class-hsw-email-verify.php`, `includes/class-hsw-account-support.php`):
  - Replaced all 6-digit OTP and ticket math captcha calls from `wp_rand()` to `random_int()`, ensuring cryptographic randomness even on WordPress 6.0–6.3.
- **Scoped Cache Purge on `hsw_account_settings`** (`includes/class-hsw-optimizer.php`):
  - Backend-only account changes (support email, Telegram/WhatsApp tokens, wallet gateway config, OTP TTLs) no longer purge any cache; visual account updates purge only the My Account page via `purge_account_page()` rather than wiping the entire store with `litespeed_purge_all`.
- **Conditional Archive LCP Preload** (`includes/class-hsw-optimizer.php`):
  - `preload_archive_lcp()` now verifies via `archive_uses_hsw_grid()` that the site actually renders `hsw-archive-grid` / `hsw-archive-page` before emitting `<link rel="preload">`.

### P1 & P2 Improvements
- **`GET /hsw/v1/qty-nonce` No-Cache & Same-Origin** (`includes/class-hsw-rest.php`): Sends explicit `Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private`, `Vary: Cookie`, `X-LiteSpeed-Cache-Control: no-cache`, and blocks `cross-site` requests.
- **Accessibility & Multi-Site Defaults** (`includes/class-hsw-widget-base.php`, `includes/class-hsw-security.php`, `includes/class-hsw-plugin.php`): Removed invalid `aria-disabled="true"` from non-interactive `<span class="hsw-loop__btn--oos">`, set default `block_rest_users` to `'no'` for fresh installs, and declared WooCommerce `cart_checkout_blocks` compatibility.
- **Frontend JS Escaping, Modals & Custom Fonts** (`assets/js/hsw-account.js`, `assets/js/hsw-product.js`, `assets/js/hsw-post.js`, `assets/js/hsw-checkout.js`, `includes/class-hsw-404.php`, `includes/class-hsw-login.php`, `widgets/class-hsw-widget-post-page.php`, `uninstall.php`): Replaced `window.confirm()` with an accessible `.hsw-ac__modal` dialog, replaced `window.prompt()` and `console.warn`, HTML-escaped interpolated strings, respected custom palette fonts on 404 pages, added `wrapper_tag` (`main` default vs `div`) to `HSW_Widget_Post_Page`, and added transient/optional wallet-table cleanup in `uninstall.php`.
