# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.0.x   | :white_check_mark: |

## Reporting a Vulnerability

**Please do NOT report security vulnerabilities through public GitHub issues.**

Instead, email **security@speedlensai.com** with:
- Description of the vulnerability
- Steps to reproduce
- Potential impact assessment
- Your suggested fix (optional)

We will respond within 48 hours and work with you to understand and address the issue.

## Security Architecture

### API Key Protection
- All API keys are encrypted at rest using AES-256-CBC
- Encryption key is derived from WordPress SECRET_KEY constants (installation-specific)
- API keys are NEVER returned in REST API responses
- API keys are NEVER embedded in frontend JavaScript
- API keys are NEVER logged

### REST API Security
- All admin endpoints require `speedlens_view_reports` capability (admin only)
- Settings endpoints require `speedlens_manage_settings` capability
- WordPress nonce verification on all state-changing requests
- RUM endpoint uses nonce verification + IP-based rate limiting

### Data Privacy
- All telemetry stored locally — never transmitted to external servers
- RUM collects anonymous performance metrics only (no PII)
- No tracking, analytics, or data sharing

### Input Sanitisation
- All REST API inputs validated and sanitised
- SQL queries use $wpdb->prepare() exclusively
- XSS prevented via output escaping throughout

### Capabilities
The plugin uses custom capabilities (`speedlens_view_reports`, `speedlens_manage_settings`) assigned only to administrators.
