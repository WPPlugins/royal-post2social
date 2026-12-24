=== Royal Post2Social ===
Contributors: mehdiakram
Tags: social media, auto post, social scheduler, buffer, telegram
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 26.12.23.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Auto-publish WordPress posts, pages, and custom post types to Buffer, Zernio, Telegram, Bluesky, Mastodon, Discord, and Slack.

== Description ==

**Royal Post2Social** is a modern, lightweight, multilingual-ready social media auto-poster and scheduler for WordPress. Connect social scheduling hubs (Buffer and Zernio) and direct social channels (Telegram, Bluesky, Mastodon, Discord, and Slack) in minutes—all from one unified WordPress dashboard with unlimited accounts, channel rules, and log retention.

### Key Features (Free Core)

* **Multi-Hub Scheduling Support:** Connect **Buffer** (official GraphQL API) and **Zernio** (Unified Social API v1 with automatic presigned media upload) to publish and queue updates across Facebook, Instagram, LinkedIn, Google Business Profile, Pinterest, X, Threads, TikTok, YouTube, and more.
* **Direct Social Channels (Zero OAuth App Setup):** Publish directly to **Telegram** (Bot API), **Bluesky** (AT Protocol with rich link & hashtag facets), **Mastodon**, **Discord** (Rich Embeds), and **Slack** (Block Kit).
* **WordPress Auto-Publish & Update Rules:** Configure `On Publish` and `On Update` rules across all public post types (Posts, Pages, WooCommerce Products, and Custom Post Types) with unlimited status messages per channel, schedule modes (`Share Immediately`, `Add to Queue`, `Top of Queue`, `Custom Delay`, `Relative to Custom Field Date`, `Draft`), and media modes.
* **Dynamic Status Tags with `{` Autocomplete:** Insert `{title}`, `{excerpt:words(30)}`, `{content:characters(200)}`, `{url}`, `{short_url}`, `{hashtags}`, `{categories}`, `{tags}`, `{author}`, `{date}`, `{language}`, and `{language_code}` with clickable tag chips and live post previews.
* **Manual Social Post Composer & Visual Calendar:** Create and schedule standalone social posts independent of WordPress blog posts, track per-channel delivery status, view everything on a visual monthly calendar, and retry failed targets in one click.
* **Per-Post Metabox:** Enable or disable auto-publishing per post, trigger immediate sending, reset duplicate locks, and inspect recent post activity logs right inside the editor.
* **Google Business Profile Text Sanitizer:** Automatically strips phone numbers and hashtags and enforces GBP character limits.
* **Multilingual & RTL Ready:** 100% translatable PHP & JavaScript strings (GlotPress and translate.wordpress.org ready), full RTL layout support, and Polylang/WPML `{language}` tag awareness.
* **Privacy & Security First:** Encrypted credential storage (AES-256-CBC), secret redaction in logs, strict nonce/capability checks, and optional complete data removal on uninstall.

### Extending with Royal Post2Social Pro

Need agency-grade automation? The optional **Royal Post2Social Pro** add-on seamlessly extends the core plugin with:

* **1-Click Cloud OAuth** (Buffer, Facebook Pages, Instagram, LinkedIn Personal & Company, Google Business Profile, Pinterest, X, and YouTube) with atomic token rotation and keep-alive.
* **Zoho Social API v2** hub + 9 additional Direct Channels (Microsoft Teams, Reddit, Medium, Dev.to, Ghost, Tumblr, Pixelfed, Lemmy, and Remote WordPress).
* **Conditional Publishing Rules** (Author, Taxonomy, Polylang/WPML Language routing, and Custom Field rules).
* **Per-Network Rich Metadata:** Facebook Feed/Story/Reel, Instagram Collaborators, Pinterest Board selection, Google Business Profile Offer/Event CTAs, YouTube/TikTok titles, and First Comment support.
* **Advanced Dynamic Tags** (ACF, Yoast SEO, Rank Math, AIOSEO, SEOPress, WooCommerce, Events plugins, Bitly).
* **Advanced Media Engine:** Multi-image (up to 10 / WooCommerce Gallery), Native Video, WebP-to-JPG converter, and **GD Text-to-Image Social Card Generator** (English & Bengali).
* **Evergreen Auto-Repost Scheduler**, **AJAX Bulk Publisher**, **Per-Post Full Metabox Override**, **Role Access Control**, **CSV Log Export**, and **WP-CLI** commands.

### Third-Party Libraries

This plugin bundles the following open-source library locally (no external CDN requests):

* **SweetAlert2** (`v11.26.25`) — Licensed under the MIT License (GPLv2-compatible). Unminified source code is available at [SweetAlert2 on GitHub](https://github.com/sweetalert2/sweetalert2).

== External services ==

This plugin connects to external third-party APIs **only when an administrator explicitly configures and enables a corresponding account/channel** to verify credentials, sync connected social profiles, or publish/schedule posts. No data is transmitted to any external service before you add credentials.

1. **Buffer GraphQL API (`https://api.buffer.com`)**
   * **What is sent:** Your Buffer API key (in Authorization header), organization/channel queries, and social post content/media URLs when publishing.
   * **Terms & Privacy:** [Buffer Terms of Service](https://buffer.com/legal#terms) | [Buffer Privacy Policy](https://buffer.com/legal#privacy)
2. **Zernio API v1 (`https://zernio.com/api/v1`)**
   * **What is sent:** Your Zernio API key, workspace/account sync requests, media files (via presigned upload when needed), and social post payloads.
   * **Terms & Privacy:** [Zernio Terms of Service](https://zernio.com/terms) | [Zernio Privacy Policy](https://zernio.com/privacy)
3. **Telegram Bot API (`https://api.telegram.org`)**
   * **What is sent:** Your Bot Token, target Chat ID, and post text/photo URLs.
   * **Terms & Privacy:** [Telegram Privacy Policy](https://telegram.org/privacy)
4. **Bluesky AT Protocol (`https://bsky.social`)**
   * **What is sent:** Your Bluesky handle, App Password (session creation), image blobs, and post records.
   * **Terms & Privacy:** [Bluesky Terms of Service](https://bsky.social/about/support/tos) | [Bluesky Privacy Policy](https://bsky.social/about/support/privacy-policy)
5. **Mastodon (User-Configured Instance URL)**
   * **What is sent:** Your Mastodon access token, media uploads, and status payloads to the Mastodon server you enter.
   * **Terms & Privacy:** Governed by the terms and privacy policy of your chosen Mastodon instance.
6. **Discord Incoming Webhooks (`https://discord.com/api/webhooks/...`)**
   * **What is sent:** Post title, text, link, and image embed to the webhook URL you configure.
   * **Terms & Privacy:** [Discord Terms of Service](https://discord.com/terms) | [Discord Privacy Policy](https://discord.com/privacy)
7. **Slack Incoming Webhooks (`https://hooks.slack.com/...`)**
   * **What is sent:** Block Kit formatted post text, link, and image URL to the webhook URL you configure.
   * **Terms & Privacy:** [Slack Terms of Service](https://slack.com/terms-of-service) | [Slack Privacy Policy](https://slack.com/privacy-policy)

== Installation ==

1. Upload the `royal-post2social` folder to `/wp-content/plugins/` or install directly through the WordPress Plugins screen.
2. Activate **Royal Post2Social**.
3. Navigate to **Royal Post2Social -> Accounts & Channels** to connect Buffer, Zernio, Telegram, Bluesky, Mastodon, Discord, or Slack.
4. Configure your message templates under **Royal Post2Social -> Auto-Publish Rules** or publish directly via **Composer**.

== Frequently Asked Questions ==

= Does the free version require a license key or external registration? =
No. The WordPress.org plugin works completely out of the box with unlimited accounts, channel rules, and log retention using your own API keys, bot tokens, app passwords, or webhooks—no account registration or license key is required.

= Does it support multilingual sites and RTL languages? =
Yes. All PHP and JavaScript interface strings are fully internationalized for GlotPress (`translate.wordpress.org`), CSS uses logical properties for RTL languages (Arabic, Hebrew, Urdu, Persian), and `{language}` / `{language_code}` dynamic tags automatically detect Polylang and WPML languages.

= Will uninstalling the plugin delete my data? =
By default, your accounts, rules, and logs are preserved so updates or reinstalls never lose settings. If you want a complete cleanup on uninstall, enable "Delete all plugin tables, accounts, and settings upon plugin uninstallation" under **Settings**.

== Changelog ==

= 26.12.23.2 =
* Tweak: Unified height (`38px`) across all single-line inputs (including `type="date"`), selects, and inline action buttons, and kept `.rwsp-inline-pair` controls (such as Bulk Publisher Search + Load) aligned on one row.

= 26.12.23.1 =
* Fix: Updated Buffer `createPost` media payload to match the GraphQL `@oneOf` `AssetInput` list format (`[{ image: { url, metadata: { altText } } }]` / `[{ video: { url } }]`) instead of the rejected `{ images: [...] }` / `{ videos: [...] }` object shape.

= 26.12.23 =
* Improvement: Added official plugin brand icons (`icon-128x128.png`, `icon-256x256.png`) and header banners (`banner-772x250.jpg`, `banner-1544x500.jpg`) under `assets/images/`.

= 26.12.18 =
* Improvement: Enabled auto-publishing for all public post types (Posts, Pages, WooCommerce Products, and Custom Post Types) and added `On Update` trigger rules natively in the core plugin.
* Improvement: Enabled unlimited status messages per channel (with Add/Remove controls) and `Relative to Custom Field Date` scheduling in Auto-Publish Rules.
* Improvement: Moved extension-only defaults, sanitization rules, and UI labels cleanly out of core into extensibility filters, and replaced `TRUNCATE TABLE` with `DELETE FROM` for full SQLite compatibility.

= 26.12.13 =
* Improvement: Renamed plugin and slug to **Royal Post2Social** (`royal-post2social`) with unified `royaltechbd.com` URLs (`Plugin URI: https://royaltechbd.com/royal-post2social`, `Author URI: https://royaltechbd.com`).
* Improvement: Removed all artificial core limits (now supports unlimited accounts per provider, unlimited statuses per channel, and configurable/unlimited log retention).
* Improvement: Hardened SQLite compatibility by assigning globally unique index names per table in `RWSP_DB::install()`, sanitized nested `$_POST` payloads immediately via `map_deep()`, moved admin menu position to `81`, added direct Zernio Terms & Privacy links in `readme.txt`, and removed bundled `.po`/`.mo` files in favor of `translate.wordpress.org`.

= 26.12.11.9 =
* Improvement: Refactored dynamic SQL filtering in logs, REST API, channel sync, and posts list views to use static `$wpdb->prepare()` queries with `%i` table identifiers, resolving all PHPCS/Plugin Check database warnings.

= 26.12.11.8 =
* Tweak: Updated `Tested up to` in `readme.txt` to `7.2` to match the latest WordPress release.

= 26.12.11.7 =
* Tweak: Updated `Author URI` to `https://shamokaldarpon.com`.

= 26.12.11.6 =
* Fix: Updated `Plugin URI` to `https://royaltechbd.com/royal-wp2socialpost` so it is distinct from `Author URI` (`https://royaltechbd.com`) as required by the WordPress.org Plugin Directory submission check.

= 26.12.11.5 =
* Improvement: Reorganized Accounts & Channels into instant client-side tabs (Connected Accounts, 1-Click Cloud OAuth when Pro is active, Scheduling Hubs, and Direct Channels).
* Improvement: Scheduling Hubs (Buffer, Zernio, Zoho) now use horizontal provider tabs with one clean connection form per tab.
* Improvement: Direct Channels now use a SocialManager-style split-pane layout with a clickable platform card grid on the left and credential form, description, and docs link on the right.

= 26.12.11.4 =
* Fix: Prevented long unbroken helper strings (such as comma-separated OAuth scopes) from overflowing provider cards and triggering horizontal page scroll by adding `min-width: 0` on grid items and `overflow-wrap: anywhere` on card fields and help text.
* Fix: Top-aligned form fields inside shorter provider cards while keeping action buttons aligned at the bottom of each card.

= 26.12.11.3 =
* Improvement: Added instant AJAX tab switching (`rwsp_load_tab`) so clicking plugin tabs, sub-tabs, WordPress submenu links, Quick Actions, pagination, or filter forms loads views immediately without full page reloads—dynamically updating the animated page header, URL history (`pushState`/`popstate`), sidebar highlight, and interactive tab widgets (Visual Calendar, Composer counter, and Pro Bulk Publisher).

= 26.12.11.2 =
* Improvement: Prepared plugin for WordPress.org Plugin Directory submission (Plugin Check / PCP compliance).
* Improvement: Updated `readme.txt` metadata (`Contributors: mehdiakram`, 5 tags limit, `Tested up to: 7.1`, bundled SweetAlert2 source/license disclosure) and shortened main plugin header description under 150 characters.
* Improvement: Removed discouraged `load_plugin_textdomain()` call (WordPress 4.6+ automatically loads translations from translate.wordpress.org).
* Improvement: Hardened custom database queries with WordPress 6.2+ `%i` identifier placeholders, replaced local `file_get_contents()` calls with `WP_Filesystem`, prefixed all admin view template variables (`$rwsp_*`), and localized remaining provider HTTP error strings.

= 26.12.11.1 =
* Improvement: Redesigned admin UI/UX with a Royal Sentinel-inspired animated gradient page header featuring rotating ambient light sweeps, drifting glow orbs, per-tab color themes, a floating circular icon badge, glassmorphic status pills, and a top-bar quick CTA.
* Improvement: Upgraded admin navigation bar with Dashicons and gradient active tabs, accented Dashboard KPI stat cards with icon badges, a Quick Actions bar, refined rounded tables, friendly empty states, modern CSS toggle switches in Settings and Auto-Publish Rules, and an upgraded Per-Post Metabox.
* Improvement: Enhanced Composer channel selection (Select All / Clear buttons, selected counter pill, active selection highlights), Visual Calendar (Today jump button, current-day highlight, and color-coded status legend), dynamic tag click feedback, and full `prefers-reduced-motion` and RTL support.

= 26.12.11 =
* Feature: Initial WordPress.org Free Core release of Royal WP2SocialPost with unified provider architecture (`RWSP_Provider_Interface`) and clean extension hooks.
* Feature: Added Buffer GraphQL API and Zernio Unified Social API v1 hubs (API Key connection, channel & Pinterest board sync, Zernio presigned local media uploads).
* Feature: Added Direct Channels for Telegram, Bluesky (AT Protocol with link/hashtag facets & blob images), Mastodon (with media upload), Discord (Rich Embeds), and Slack (Block Kit).
* Feature: Added WordPress Auto-Publish Rules with Dynamic Tags (`{` autocomplete, clickable tag chips, live preview, Polylang/WPML `{language}` tags), Manual Social Post Composer, WP-Cron Scheduler, Visual Monthly Calendar, Per-Channel Retry, Per-Post Metabox, GBP Text Sanitizer, Test Mode, REST API (`rwsp/v1`), and Encrypted Credential Storage.
* Improvement: Full multilingual i18n (PHP + JS localization, `.pot` template, bundled `bn_BD` translations) and RTL-ready CSS layout.
