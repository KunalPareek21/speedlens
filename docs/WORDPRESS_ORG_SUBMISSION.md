# WordPress.org Submission Checklist

## Before Submitting

### Plugin Requirements
- [x] Plugin header with all required fields (Name, Version, Requires at least, Requires PHP, License)
- [x] Stable tag matches the version in the plugin header
- [x] `readme.txt` in WordPress.org format
- [x] GPL-compatible license (GPL-2.0-or-later)
- [x] No encrypted or obfuscated code
- [x] No external library loading without disclosure

### WordPress Coding Standards
- [x] All PHP passes PHPCS with WordPress ruleset
- [x] Proper text domain (`speedlens-ai`) on all translatable strings
- [x] `load_plugin_textdomain()` called correctly
- [x] All user input sanitised before use
- [x] All output escaped before display
- [x] SQL queries use `$wpdb->prepare()`
- [x] Nonce verification on all form submissions
- [x] Capability checks on all admin actions and REST endpoints
- [x] No direct file system access outside plugin directory
- [x] Uninstall handler removes all plugin data

### Performance
- [x] Plugin loads only what is needed
- [x] Admin-only code wrapped in `is_admin()` checks
- [x] No heavy operations on every page load
- [x] No synchronous external HTTP calls on frontend

### Security
- [x] No eval() or create_function()
- [x] No base64_decode() on executable code
- [x] No remote code execution patterns
- [x] API keys encrypted before storage
- [x] No sensitive data in frontend JS

### WordPress.org Assets (prepare before submission)
- [ ] Plugin icon: `assets/icon-128x128.png` and `assets/icon-256x256.png`
- [ ] Plugin banner: `assets/banner-772x250.png` and `assets/banner-1544x500.png`
- [ ] Screenshots: `assets/screenshot-1.png` through `screenshot-8.png`
- [ ] All assets in PNG or JPG format

## Submission Process

1. **Create your WordPress.org account** at https://login.wordpress.org/register/
2. **Submit your plugin** at https://wordpress.org/plugins/developers/add/
3. **Attach a ZIP** of the plugin (use the ZIP created by the GitHub Actions workflow)
4. **Wait for review** — typically 1-2 weeks for new plugins
5. **Address reviewer feedback** — they may request changes to coding standards

## Common Review Issues to Pre-empt

- Direct database queries without caching: already addressed with phpcs:ignore comments where necessary
- Inline JavaScript: all JS is properly enqueued
- Missing nonce checks: all endpoints verified
- Remote API calls: disclosed in readme.txt, only made when user explicitly configures AI provider

## SVN Deployment (after approval)

```bash
# Check out your plugin's SVN repository
svn co https://plugins.svn.wordpress.org/speedlens-ai/ speedlens-ai-svn

# Copy trunk contents
cp -r /path/to/plugin/build/* speedlens-ai-svn/trunk/

# Add new files
cd speedlens-ai-svn
svn add trunk/* --force

# Tag a release
svn cp trunk tags/1.0.0

# Commit
svn commit -m "Tagging version 1.0.0"
```
