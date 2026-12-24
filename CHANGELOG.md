# Changelog

All notable changes to **Royal Post2Social** will be documented in this file.

## [26.12.23.2] - 2026-12-23
### Changed
- Styled `input[type="date"]` consistently with other form inputs in `assets/css/admin.css` and unified height (`38px`) across single-line inputs, selects, and inline pair buttons.
- Updated `.rwsp-inline-pair` to keep paired controls (such as Search + Load in Bulk Publisher and Delay + Unit in Auto-Publish Rules) on a single aligned row without wrapping.

## [26.12.23.1] - 2026-12-23
### Fixed
- Updated Buffer `createPost` media payload in `RWSP_Provider_Buffer::build_create_post_input()` to send an ordered list of `@oneOf` `AssetInput` objects (`[{ image: { url, metadata: { altText } } }]` and `[{ video: { url } }]`) and renamed image metadata `alt` to `altText`, resolving GraphQL validation errors during publishing and bulk publishing.

## [26.12.23] - 2026-12-23
### Added
- Official plugin brand icons (`assets/images/icon-128x128.png`, `assets/images/icon-256x256.png`) and WordPress header banners (`assets/images/banner-772x250.jpg`, `assets/images/banner-1544x500.jpg`).

## [26.12.18] - 2026-12-18
### Added
- Native support for all public post types (Posts, Pages, WooCommerce Products, and Custom Post Types) and `On Update` trigger rules in Free Core.
- Native UI controls for adding/removing unlimited status messages per channel and configuring `Relative to Custom Field Date` scheduling in Auto-Publish Rules.

### Changed
- Removed dormant extension-only settings, status rule fields, provider registries, and repost/bulk references from Free Core in favor of standard WordPress extensibility hooks.
- Updated `RWSP_DB::clear_logs()` to use `DELETE FROM` instead of `TRUNCATE TABLE` for universal MySQL and SQLite compatibility.

## [26.12.13] - 2026-12-13
### Changed
- Renamed plugin and slug to **Royal Post2Social** (`royal-post2social`), updated `Plugin URI` (`https://royaltechbd.com/royal-post2social`), `Author URI` (`https://royaltechbd.com`), and text domain (`royal-post2social`).
- Removed artificial core limits: unlimited accounts per provider, unlimited statuses per channel, and unlimited (`0`) log retention are now fully enabled in core.
- Sanitized nested `$_POST` payloads immediately with `map_deep()`, moved top-level admin menu position from `24` to `81`, updated Zernio legal links (`https://zernio.com/terms` and `https://zernio.com/privacy`), and removed bundled `.po`/`.mo` files in favor of `translate.wordpress.org`.
- Assigned table-unique SQL index names (`idx_acc_*`, `idx_ch_*`, `idx_sp_*`, `idx_pt_*`, `idx_log_*`) in `RWSP_DB::install()` for full SQLite compatibility.

## [26.12.11.9] - 2026-12-11
### Improved
- Refactored dynamic SQL filtering in logs, REST API, channel sync cleanup, and posts list views to static `$wpdb->prepare()` queries with `%i` identifiers, eliminating all PHPCS/Plugin Check database warnings.

## [26.12.11.8] - 2026-12-11
### Changed
- Updated `Tested up to` in `readme.txt` to `7.2` to match the current WordPress release.

## [26.12.11.7] - 2026-12-11
### Changed
- Updated `Author URI` to `https://shamokaldarpon.com`.

## [26.12.11.6] - 2026-12-11
### Fixed
- Updated `Plugin URI` to `https://royaltechbd.com/royal-wp2socialpost` so it differs from `Author URI` (`https://royaltechbd.com`) per WordPress.org submission requirements.

## [26.12.11.5] - 2026-12-11
### Improved
- Reorganized the Accounts & Channels screen into instant client-side tabs: Connected Accounts, 1-Click Cloud OAuth (Pro), Scheduling Hubs, and Direct Channels.
- Scheduling Hubs now use horizontal provider tabs (Buffer, Zernio, Zoho) showing one focused connection form at a time.
- Direct Channels now use a SocialManager-style split-pane layout: a clickable platform card grid on the left and credentials form, description, and docs link on the right.

## [26.12.11.4] - 2026-12-11
### Fixed
- Fixed horizontal overflow in provider cards caused by long unbroken strings (e.g., comma-separated Zoho OAuth scopes) by enforcing `min-width: 0` on grid tracks/children and `overflow-wrap: anywhere` on field help text and cards.
- Fixed vertical form alignment in shorter provider cards so form fields start cleanly at the top while action rows align evenly at the bottom.

## [26.12.11.3] - 2026-12-11
### Improved
- Added instant AJAX tab switching (`wp_ajax_rwsp_load_tab`) so clicking top navigation tabs, WordPress submenu links, sub-tabs, Quick Actions, pagination, or GET filter forms loads views immediately with a smooth top shimmer progress bar and fade-in transition—dynamically updating the animated page header theme/title/icon/CTA, browser URL history (`pushState`/`popstate`), sidebar submenu state, and tab widgets (Visual Calendar, Composer counter, and Pro Bulk Publisher) without full page reloads.

## [26.12.11.2] - 2026-12-11
### Improved
- Prepared Free Core package for WordPress.org Plugin Directory submission and Plugin Check (PCP) compliance.
- Updated `readme.txt` (`Contributors: mehdiakram`, trimmed to 5 tags, updated `Tested up to: 7.1`, documented bundled SweetAlert2 v11.26.25 MIT source) and shortened plugin header description under 150 characters.
- Removed discouraged `load_plugin_textdomain()` call (WordPress 4.6+ auto-loads translations).
- Updated custom SQL queries across core classes, REST API, views, and `uninstall.php` to use WordPress 6.2+ `%i` identifier placeholders.
- Replaced local `file_get_contents()` calls with `WP_Filesystem` (`RWSP_Media::read_local_file_bytes()`), prefixed all admin view template variables with `$rwsp_`, and localized remaining provider HTTP error strings.

## [26.12.11.1] - 2026-12-11
### Improved
- Redesigned admin UI/UX with a Royal Sentinel-inspired animated gradient page header featuring rotating ambient radial highlights, drifting glow orbs, subtle dot-mesh overlay, contextual per-tab gradient themes, a floating glass icon badge, frosted status/version pills, and a quick hero CTA.
- Upgraded navigation tabs with Dashicons, Dashboard KPI cards with colored left accents and icon badges, Quick Actions bar, modern CSS toggle switches across Settings and Auto-Publish Rules, polished rounded tables, friendly empty states, and a cleaner Per-Post Metabox.
- Enhanced interactive UX with Composer Select All / Clear channel controls and live selected-count indicator, Visual Calendar Today button, active-day highlight and status legend, dynamic tag chip insertion feedback, RTL logical properties, and `prefers-reduced-motion` accessibility support.

## [26.12.11] - 2026-12-11
### Added
- Unified WordPress.org-compliant Free Core plugin (`royal-wp2socialpost`) with modular `RWSP_Provider_Interface` and Pro add-on hook architecture.
- Custom `$wpdb` database tables (`wp_rwsp_accounts`, `wp_rwsp_channels`, `wp_rwsp_social_posts`, `wp_rwsp_post_targets`, `wp_rwsp_logs`) with AES-256-CBC encrypted credential storage and atomic MySQL option mutex locking.
- Scheduling Hubs: **Buffer** (official GraphQL API) and **Zernio** (API v1 with automatic presigned media uploads and Pinterest board discovery).
- Direct Channels: **Telegram**, **Bluesky** (AT Protocol with rich facets and blob image uploads), **Mastodon**, **Discord**, and **Slack**.
- Auto-Publish Rules engine with Dynamic Tags (`{` autocomplete, clickable chips, live preview, Polylang/WPML `{language}` / `{language_code}` detection).
- Standalone Manual Social Post Composer, WP-Cron Scheduler, Posts List with per-channel delivery status & Retry Failed, and Visual Monthly Calendar powered by authenticated REST API (`rwsp/v1`).
- Per-Post Metabox (mode toggle, Send Now, Reset Sent Lock, Mini Log), Google Business Profile text sanitizer, Test/Dry-Run mode, and safe optional uninstall cleanup.
- Full multilingual support (English default, `.pot` template, bundled Bengali `bn_BD`, localized JavaScript strings, and RTL CSS logical properties).
