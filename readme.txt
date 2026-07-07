=== SpeedLens ===
Contributors: kunalpareek
Tags: performance, speed, core web vitals, profiling, debugging
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enterprise-grade WordPress performance intelligence platform. Real measurements, precise attribution, and actionable diagnostics — no caching, no guesswork.

== Description ==

SpeedLens is a professional performance diagnostics platform for WordPress. It shows you **exactly** why your site is slow, which plugins are causing it, and what database queries are running on every page load — with real measurements and precise attribution.

**This is NOT a caching plugin.** SpeedLens is a performance *intelligence* and *diagnostics* platform. It does not cache pages, minify assets, or claim to make your site "X% faster." What it does is give you the accurate data you need to make informed decisions.

= Core Features =

**Plugin Performance Profiler**
Measures execution time, memory consumption, and database query count for every active plugin on every page load. Ranked by total performance impact. Identify which plugins are genuinely expensive rather than relying on guesswork.

**Frontend Asset Debugger**
Detects render-blocking scripts, duplicate JavaScript library versions, CSS framework conflicts, unused stylesheets, and Google Fonts loading overhead. Each issue is attributed to the responsible plugin.

**Core Web Vitals Intelligence**
Collects Largest Contentful Paint (LCP), Cumulative Layout Shift (CLS), Interaction to Next Paint (INP), First Contentful Paint (FCP), and Time to First Byte (TTFB) from real visitors using the Web Vitals API. Mobile vs. desktop breakdown included. Historical trend tracking over configurable periods.

**Database Performance Scanner**
Detects slow queries from current request instrumentation. Analyses autoload option bloat, expired transient accumulation, table fragmentation from INFORMATION_SCHEMA, and orphaned option keys left by removed plugins.

**Waterfall Timeline**
A DevTools-style timeline rendering plugin load events, hook execution timing, and database queries on a shared time axis. Useful for identifying sequential bottlenecks and plugin load order issues.

**System Analysis Engine**
Works entirely offline — no external API calls, no configuration required. Generates deterministic, rule-based explanations of performance issues. Example output: "This plugin executes 124 database queries, adding 780ms to your server response time on every request."

**AI Explanation Layer (Optional)**
When enabled, connects to your chosen AI provider to generate beginner-friendly explanations and context-aware optimization suggestions. Fully optional — the plugin is completely functional without it. Supports OpenAI, Anthropic Claude, Google Gemini, and OpenRouter.

= Privacy =

* All collected telemetry is stored locally in your WordPress database only
* No data is sent to external servers unless you explicitly enable the AI explanation layer
* Real User Monitoring collects anonymous performance metrics — no personally identifiable information
* AI API keys are encrypted using AES-256-CBC before storage and are never returned in browser responses or logs

= This Plugin Is For =

* Developers diagnosing slow WordPress sites
* Agencies auditing client sites before performance optimization work
* Site owners who want objective data about plugin performance costs
* Anyone who needs real measurements rather than marketing claims

= What This Plugin Does Not Do =

* Does not cache pages
* Does not minify or concatenate CSS/JS
* Does not compress images
* Does not serve pages faster — it measures them accurately

= Requirements =

* WordPress 6.0 or higher
* PHP 8.0 or higher
* MySQL 5.7+ or MariaDB 10.3+ (standard shared hosting compatible)
* Modern browser for the admin dashboard (Chrome 90+, Firefox 88+, Safari 14+)

== Installation ==

1. Upload the `speedlens` folder to `/wp-content/plugins/`
2. Activate through the **Plugins** screen in WordPress admin
3. Navigate to **SpeedLens** in the WordPress admin menu
4. Review the Overview dashboard — data collection begins immediately
5. (Optional) Go to **Settings → AI Settings** to connect an AI provider for enhanced explanations

== Frequently Asked Questions ==

= Does SpeedLens affect my site's performance? =

SpeedLens uses lightweight instrumentation with minimal overhead. The telemetry collector initialises at PHP startup and records events in O(1) time per event. On high-traffic production sites, you can reduce the sampling rate to capture only a percentage of requests, keeping the storage and CPU impact minimal.

= Do I need an AI API key? =

No. The System Analysis Engine operates entirely offline and generates accurate, actionable explanations without any external API calls. AI is a completely optional layer that can be enabled later.

= Which AI providers are supported? =

OpenAI (GPT-4o, GPT-4.1), Anthropic Claude (Sonnet, Haiku, Opus), Google Gemini (2.0 Flash, 1.5 Pro), and OpenRouter (200+ models via a single key). Each provider is independently configurable.

= Are API keys stored securely? =

Yes. Keys are encrypted with AES-256-CBC, keyed from your WordPress authentication keys and site URL, before storage. They are never returned in REST API GET responses, never logged, and never embedded in frontend JavaScript.

= Does this work alongside caching plugins? =

Yes. SpeedLens instruments performance before caching plugins serve cached pages, capturing true server-side costs. Use it alongside WP Rocket, W3 Total Cache, or similar plugins for a complete picture.

= Does this work on shared hosting? =

Yes. SpeedLens requires only PHP 8.0+ and standard MySQL/MariaDB. It does not require Node.js, Redis, or any non-standard server extensions. The telemetry system degrades gracefully if SAVEQUERIES is already defined.

= Does SpeedLens collect any data from my visitors? =

The Real User Monitoring (RUM) system collects anonymous Web Vitals metrics (LCP, CLS, INP, FCP, TTFB) from your visitors. No names, emails, IP addresses, or other PII are collected or stored. A per-tab session ID (non-persistent, sessionStorage only) is used for deduplication and is never stored server-side.

== Screenshots ==

1. Overview Dashboard — performance score, metric summary cards, and issues list
2. Plugin Profiler — ranked table showing execution time, memory, and query counts per plugin
3. Frontend Assets — render-blocking detector, duplicate library scanner, asset attribution
4. Core Web Vitals — LCP, CLS, INP, FCP, TTFB with historical trend charts
5. Database Scanner — slow query log, autoload analysis, transient audit, table health
6. Waterfall Timeline — DevTools-style plugin execution and query visualization
7. Insights — system analysis and optional AI-powered explanations
8. Logs — query log browser with duration, plugin, and hook attribution
9. Settings — general configuration and optional AI provider setup

== Changelog ==

= 1.0.0 =
* Initial release
* Plugin Performance Profiler with per-plugin execution time, memory, and query attribution
* Frontend Asset Debugger with render-blocking and duplicate library detection
* Core Web Vitals Real User Monitoring (LCP, CLS, INP, FCP, TTFB)
* Database Performance Scanner (slow queries, autoload bloat, transient analysis, table fragmentation)
* Waterfall Timeline visualization
* System Analysis Engine (offline, deterministic)
* Optional AI Explanation Layer (OpenAI, Claude, Gemini, OpenRouter)
* AES-256-CBC encrypted API key storage
* PHP-native admin dashboard (no Node.js runtime dependency)
* REST API with capability-based access control

== Upgrade Notice ==

= 1.0.0 =
Initial release.
