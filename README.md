# SpeedLens

![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-blue)
![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777bb4)
![License: GPL-2.0+](https://img.shields.io/badge/License-GPL--2.0%2B-green)

**Professional WordPress performance intelligence platform.**

SpeedLens tells you exactly why your WordPress site is slow — which plugins, which queries, which assets — with real measurements and precise attribution. It is a diagnostics and observability tool, not a caching plugin.

---

## What SpeedLens Does (and doesn't do)

**Does:**
- Measure plugin execution time, memory, and query counts on every page load
- Detect render-blocking scripts, duplicate libraries, and asset attribution
- Collect Core Web Vitals from real visitors (LCP, CLS, INP, FCP, TTFB)
- Scan your database for slow queries, autoload bloat, and table fragmentation
- Render a DevTools-style waterfall timeline of plugin and query execution
- Generate deterministic, offline performance explanations
- Optionally connect to an AI provider for beginner-friendly recommendations

**Does not:**
- Cache pages
- Minify or concatenate CSS/JS
- Compress images
- Modify your site's output in any way

---

## Features

### Plugin Performance Profiler
Measures per-plugin execution time, memory delta, and database query count. Every active plugin is ranked by total performance cost. Data is attributed precisely — not estimated.

### Frontend Asset Debugger
Identifies render-blocking scripts and stylesheets, duplicate JavaScript library versions (e.g. multiple jQuery variants), unused enqueues, and Google Fonts loading overhead. Each issue is attributed to the responsible plugin or theme.

### Core Web Vitals (RUM)
Collects LCP, CLS, INP, FCP, and TTFB from real visitors using the native `PerformanceObserver` API — no npm dependency. Supports mobile/desktop breakdown, configurable sampling rate, and historical trend charts.

### Database Scanner
Analyses slow queries from request instrumentation, autoload option bloat, expired transient accumulation, and table fragmentation via `INFORMATION_SCHEMA`. Issues are attributed to the plugin that registered the option or query.

### Waterfall Timeline
SVG-based execution timeline rendering plugin load events and hook timings on a shared axis. Color-coded by severity (violet / amber / red). Responsive with `ResizeObserver`.

### Query Log Browser
Paginated browser for all captured database queries, filterable by text, minimum duration, and plugin. Rendered entirely server-side — no JavaScript required.

### System Analysis Engine (Insights)
Operates fully offline. Generates deterministic, rule-based performance explanations based on collected snapshot data. No external API calls, no configuration required.

### AI Explanation Layer (Optional)
When enabled, uses your AI provider API key to generate contextual, beginner-friendly explanations and prioritised recommendations. Supports:
- OpenAI (GPT-4o, GPT-4o-mini, GPT-4-turbo)
- Anthropic Claude (Opus, Sonnet, Haiku)
- Google Gemini (2.0 Flash, 1.5 Pro)
- OpenRouter (200+ models via one API key)

AI is completely optional — every feature works without it.

---

## Requirements

| Requirement | Minimum |
|---|---|
| WordPress | 6.0 |
| PHP | 8.0 |
| MySQL / MariaDB | 5.7 / 10.3 |
| Browser (admin) | Chrome 90+, Firefox 88+, Safari 14+ |

No Node.js. No npm. No build step. No external runtime dependencies.

---

## Installation

### From WordPress.org (recommended)
1. Go to **Plugins → Add New**
2. Search for **SpeedLens**
3. Click **Install Now**, then **Activate**

### Manual
1. Download the latest release `.zip`
2. Upload and extract to `/wp-content/plugins/speedlens/`
3. Activate through **Plugins → Installed Plugins**

### After activation
1. Navigate to **SpeedLens** in the WordPress admin sidebar
2. Visit a few pages on your site to generate profiling data
3. Return to the SpeedLens dashboard to see results
4. *(Optional)* Go to **Settings → AI Settings** to connect an AI provider

---

## Admin Pages

| Page | Path | Description |
|---|---|---|
| Overview | `speedlens-overview` | Summary dashboard with top-level metrics |
| Plugin Profiler | `speedlens-plugins` | Per-plugin execution time, memory, queries |
| Frontend Assets | `speedlens-assets` | Scripts, styles, render-blocking detection |
| Core Web Vitals | `speedlens-vitals` | RUM vitals with trend charts |
| Database | `speedlens-database` | Slow queries, autoload, transients, tables |
| Waterfall | `speedlens-waterfall` | SVG execution timeline |
| Monitoring | `speedlens-monitoring` | RUM device breakdown and trends |
| Insights | `speedlens-insights` | System analysis + optional AI explanations |
| Reports | `speedlens-reports` | Historical snapshot browser |
| Logs | `speedlens-logs` | Query log browser |
| Settings | `speedlens-settings` | General + AI configuration |

---

## REST API Reference

All endpoints are under the `speedlens/v1` namespace. Admin endpoints require the `speedlens_view_reports` capability (via `X-WP-Nonce`).

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/snapshots` | Paginated performance snapshots |
| `GET` | `/snapshots/{id}` | Single snapshot detail |
| `GET` | `/plugins/profiles` | Plugin timing profiles |
| `GET` | `/assets` | Enqueued scripts and styles |
| `GET` | `/vitals` | Core Web Vitals aggregates |
| `POST` | `/rum/collect` | Ingest RUM data (public endpoint) |
| `GET` | `/database/scan` | Database health scan |
| `GET` | `/ai/explain` | System analysis (offline) |
| `POST` | `/ai/explain` | AI-powered explanation |
| `GET` | `/ai/usage` | AI usage statistics |
| `GET` | `/settings` | Read current settings |
| `POST` | `/settings` | Update settings |

The `/rum/collect` endpoint is public and verified by a custom `X-SpeedLens-Nonce` header (not `X-WP-Nonce`).

---

## Privacy & Security

- All telemetry is stored locally in your WordPress database — nothing is sent externally unless AI is enabled
- RUM data collects no PII: no IP addresses, no names, no emails
- Session IDs are tab-scoped and non-persistent — never stored server-side
- AI API keys are encrypted with AES-256-CBC before storage and never returned in API responses
- Public RUM endpoint is rate-limited per IP (20 requests/hour) and nonce-verified

---

## Capabilities

SpeedLens registers two custom WordPress capabilities:

| Capability | Description |
|---|---|
| `speedlens_view_reports` | Access all admin pages and read API data |
| `speedlens_manage_settings` | Modify settings and manage AI configuration |

By default, both are granted to the `administrator` role on activation.

---

## Development

### Setup
```bash
composer install
```

### Code Standards
```bash
vendor/bin/phpcs
vendor/bin/phpcbf   # auto-fix
```

### Tests
```bash
vendor/bin/phpunit
```

### File Structure
```
speedlens.php                    — Plugin bootstrap
src/
  Admin/
    AdminAssets.php              — Enqueues CSS/JS
    Dashboard.php                — Menu registration + page dispatch
  API/
    RestAPIRouter.php            — Route registration
    Controllers/                 — One controller per resource
  Core/
    Plugin.php                   — Service provider bootstrap
    Settings.php                 — Settings read/write
    Encryption.php               — AES-256-CBC key storage
    Providers/                   — Service providers (DI wiring)
  Telemetry/
    TelemetryCollector.php       — Server-side profiling hook
templates/admin/                 — PHP page templates (one per admin page)
assets/
  css/admin.css                  — Full admin stylesheet (no preprocessor)
  js/admin.js                    — Admin JS (IIFE, ES2020+, no build)
  js/waterfall.js                — SVG waterfall renderer
  js/speedlens-rum-collector.js  — RUM collector (native PerformanceObserver)
```

### Architecture
SpeedLens uses a lightweight service-provider pattern with a DI container. `Plugin::boot()` iterates registered providers and calls `register()` then `boot()` on each. The telemetry collector hooks at `mu_plugins_loaded` at priority -9999 to instrument plugins before they execute.

---

## Contributing

Bug reports and pull requests are welcome. Please open an issue first for significant changes.

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/my-feature`)
3. Make changes following [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
4. Run `vendor/bin/phpcs` — all files must pass
5. Submit a pull request

---

## License

GPL-2.0-or-later — see [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html)

---

**Author:** [Kunal Pareek](https://kunalpareek.in)
