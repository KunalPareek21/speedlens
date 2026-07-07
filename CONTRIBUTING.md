# Contributing to SpeedLens AI

Thank you for your interest in contributing!

## Development Setup

### Requirements
- PHP 8.2+
- Composer
- Node.js 20+
- npm
- A local WordPress installation (Local by Flywheel, DDEV, or similar)

### Installation

```bash
# Clone the repository into your WordPress plugins directory
cd /path/to/wordpress/wp-content/plugins
git clone https://github.com/speedlens/speedlens-ai.git
cd speedlens-ai

# Install PHP dependencies
composer install

# Install JS dependencies
npm install

# Start the Vite dev server (optional, for hot reload)
npm run dev

# Or build the production bundle
npm run build
```

### Environment
Activate the plugin in WordPress and visit **SpeedLens AI** in the admin.

## Code Standards

### PHP
- Follow [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
- PHP 8.2+ features are encouraged
- All code must pass `composer phpcs`
- New services must have unit tests

### TypeScript/React
- Strict TypeScript — no `any` types
- Functional components only
- No class components
- All API calls go through `resources/js/api/client.ts`
- Must pass `npm run lint` and `npm run type-check`

## Submitting a Pull Request

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-improvement`
3. Make your changes with tests
4. Ensure CI passes: `composer test && npm run lint && npm run build`
5. Open a PR targeting the `develop` branch

## Architecture Guidelines

- New data sources → implement in `src/Profiling/` or `src/Monitoring/`
- New AI providers → implement `AIProviderInterface` in `src/AI/Providers/`
- New REST endpoints → register in `src/API/RestAPIRouter.php` + add controller
- New dashboard sections → add route in `App.tsx`, lazy-load the component

## Security

Never add code that:
- Exposes API keys in responses or logs
- Creates public endpoints without nonce verification
- Stores user PII in telemetry
- Disables WordPress nonce checks

See [SECURITY.md](SECURITY.md) for the full security policy.
