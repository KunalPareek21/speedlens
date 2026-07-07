# Changelog

All notable changes to SpeedLens AI are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
This project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Added
- PDF report export
- Email performance alerts
- WooCommerce-specific analysis module
- Elementor widget overhead profiler

---

## [1.0.0] — 2026-05-11

### Added
- **Plugin Performance Profiler** — attributes execution time, DB queries, hooks, and memory to each active plugin
- **Frontend Asset Visual Debugger** — render-blocking detector, duplicate library scanner, Google Fonts analyzer
- **Core Web Vitals Intelligence** — LCP, CLS, INP, FCP, TTFB with historical trends and device breakdown
- **Database Performance Scanner** — slow queries, autoload analysis, transient bloat, table fragmentation
- **Visual Waterfall Timeline** — Chrome DevTools-style execution visualization
- **Dual Explanation Engine**:
  - System Analysis Engine (offline, deterministic, rule-based)
  - AI Explanation Engine (optional: OpenAI, Claude, Gemini, OpenRouter)
- **AI Settings UI** — premium provider cards, masked API key management, connection testing
- **AI Usage Dashboard** — token tracking, request charts, cache hit statistics
- **Real User Monitoring (RUM)** — Core Web Vitals from real visitors at configurable sample rate
- **REST API** — full typed API under `speedlens-ai/v1` namespace
- **React + TypeScript dashboard** — dark/light mode, Framer Motion animations, TailwindCSS
- **Encrypted settings storage** — AES-256-CBC encryption for API keys
- **PSR-4 autoloading** with service container and dependency injection
- **Custom database tables** for telemetry, profiling, and AI usage
- Activation/deactivation/uninstall handlers
- GitHub Actions CI/CD workflow
- WordPress.org-ready `readme.txt`
