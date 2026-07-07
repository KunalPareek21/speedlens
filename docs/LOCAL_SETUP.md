# SpeedLens AI — Local Development Setup

## Prerequisites

| Tool | Minimum Version |
|------|----------------|
| PHP  | 8.2 |
| Composer | 2.x |
| Node.js | 20 LTS |
| npm | 9+ |
| WordPress | 6.3 |
| MySQL | 8.0 |

## Quick Start

### 1. Set up a local WordPress environment

Recommended options:
- **[Local by Flywheel](https://localwp.com/)** — easiest, one-click setup
- **[DDEV](https://ddev.com/)** — Docker-based, great for teams
- **[wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)** — official WordPress environment

### 2. Clone the plugin

```bash
# Navigate to your local WordPress plugins directory
cd /path/to/your/local-site/app/public/wp-content/plugins

# Clone the repository
git clone https://github.com/speedlens/speedlens-ai.git
cd speedlens-ai
```

### 3. Install PHP dependencies

```bash
composer install
```

### 4. Install JavaScript dependencies

```bash
npm install
```

### 5. Start development

For **hot reload during development**:

```bash
npm run dev
```

This starts a Vite dev server on `http://localhost:3333`. The admin dashboard will use hot module replacement (HMR) so changes are reflected instantly.

For a **production-like build**:

```bash
npm run build
```

Output goes to the `build/` directory. PHP reads the Vite manifest at `build/.vite/manifest.json` for hashed filenames.

### 6. Activate the plugin

1. Go to WordPress Admin → Plugins
2. Activate "SpeedLens AI"
3. Navigate to "SpeedLens AI" in the admin sidebar

## Code Quality

```bash
# PHP linting (WordPress Coding Standards)
composer phpcs

# PHP auto-fix
composer phpcbf

# PHP unit tests
composer test

# JavaScript type check
npm run type-check

# JavaScript linting
npm run lint

# JavaScript formatting
npm run format
```

## Vite Dev Server Configuration

Update the proxy target in `vite.config.ts` to match your local WordPress URL:

```ts
proxy: {
  '/wp-json': {
    target: 'http://your-local-wp.local', // ← your local WP URL
    changeOrigin: true,
  },
},
```

## Environment Variables (optional)

Create a `.env.local` file in the plugin root:

```env
VITE_WP_URL=http://your-local-wp.local
```

## Database

On first activation, SpeedLens AI creates these tables:
- `wp_speedlens_snapshots`
- `wp_speedlens_plugin_profiles`
- `wp_speedlens_query_log`
- `wp_speedlens_asset_profiles`
- `wp_speedlens_web_vitals`
- `wp_speedlens_ai_usage`
- `wp_speedlens_hook_profiles`

If you need to reset the database during development:
1. Deactivate the plugin
2. Delete the plugin
3. Re-install and re-activate

## AI Provider Setup (Optional)

1. Go to **SpeedLens AI → Settings → AI Provider**
2. Select your preferred provider
3. Enter your API key (it will be encrypted at rest)
4. Click **Test Connection** to verify
5. Enable the **AI-Powered Analysis** toggle

### Getting API Keys

| Provider | URL |
|----------|-----|
| OpenAI | https://platform.openai.com/api-keys |
| Claude | https://console.anthropic.com/ |
| Gemini | https://ai.google.dev/ |
| OpenRouter | https://openrouter.ai/keys |
