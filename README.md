# SiteFix Lab - WordPress Elementor Fixed Version

Live fixed version:
https://wp-elementor-fixed.sitefix-lab.work/

Comparison broken version:
https://wp-elementor-broken.sitefix-lab.work/

## What this repo demonstrates

A cleaned WordPress + Elementor implementation using the same dummy dental-site content as the broken lab.

The broken source is private because it intentionally contains bad-state code. This public repo contains only the clean implementation, dummy data, and setup notes.

## Fixes demonstrated

- Cleared and regenerated Elementor CSS/data
- Removed stale/missing generated CSS behavior
- Removed cache/style conflict
- Fixed mobile overflow
- Optimized hero/LCP media
- Restored responsive image behavior
- Reduced widget/card/badge bloat
- Conditionalized page-specific assets
- Stabilized layout and image dimensions
- Kept demo form local-only and non-contact

## Safety

- Dummy data only
- No client material
- No contact form
- No appointment booking
- No stored submissions
- No email sending
- No payment flow

## Stack

- WordPress 6.9.4
- PHP 8.4 via Laravel Herd locally
- Elementor 4.0.7 from WordPress.org
- Custom classic theme: `sitefix-elementor-fixed`
- SQLite Database Integration for local disposable database storage only
- MU plugin: `sitefix-disable-mail.php`

## Required routes

```text
/
/services/
/pricing/
/reviews/
/case-notes/
/evidence-checklist/
/demo-form/
```

## Local setup

Run the local installer after WordPress core and bundled plugins are present:

```bash
php tools/install-local.php
```

Admin login for local inspection only:

```text
Username: sitefix_admin
Password: sitefix-local-admin-password
```

## Elementor CSS/cache regeneration order

After removing bad-state code or deploying a new fixed build, use this order:

```bash
wp elementor flush-css --regenerate
wp cache flush
wp rewrite flush
```

Then purge server/CDN cache. The fixed implementation keeps Elementor active and uses external generated CSS, optimized image loading, optimized Gutenberg loading, disabled Font Awesome 4 shim, responsive attachment metadata, and stable theme asset versions.
