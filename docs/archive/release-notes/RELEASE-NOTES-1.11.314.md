# Release Notes — v1.11.314 (2026-11-24)

## Critical Hotfix: Fatal Error / White Screen of Death in `wp_head`

### Root Cause
- In `v1.11.310`, `HSW_Assets::preload_font()` (`includes/class-hsw-assets.php`, hooked to `wp_head` priority `4`) introduced a call to `HSW_Palette::values()`.
- `HSW_Palette` (`includes/class-hsw-palette.php`) defines `public static function get()`, not `values()`, resulting in:
  `Uncaught Error: Call to undefined method HSW_Palette::values()` inside `wp_head()` on every frontend page (`admin_head` does not call `preload_font()`).
- On sites with error reporting/Query Monitor enabled, PHP displayed the fatal error directly; on production sites with `WP_DEBUG_DISPLAY` disabled, halting execution inside `<head>` produced a blank White Screen of Death (صفحه سفید).

### Changes
- **`includes/class-hsw-assets.php`**: Updated `HSW_Assets::preload_font()` to call `HSW_Palette::get()` guarded by `method_exists( 'HSW_Palette', 'get' )`.
- **`includes/class-hsw-palette.php`**: Added `public static function values()` as a backwards-compatible alias for `self::get()` to eliminate any risk during mixed-file uploads or OPcache transitions.
- **`tools/ci-checks.php`**: Added check `6k` (`php: every HSW_*::method() static call exists`) using `token_get_all()` so every static `HSW_*::method()` call across `hamishop-elementor-widgets.php`, `includes/*.php`, and `widgets/*.php` is verified against declared class/parent/trait methods.
