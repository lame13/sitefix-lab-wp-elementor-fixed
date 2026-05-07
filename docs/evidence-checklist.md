# Fixed Elementor Evidence Checklist

Capture from `wp-elementor-fixed.sitefix-lab.work` after deployment wiring is healthy.

## Elementor broken vs fixed comparison

Controlled lab measurements. Dummy content only. Not a client result guarantee.

| URL | Broken lab | Fixed lab |
|---|---:|---:|
| Home | 59/100 | Target: 95-100 |
| Services | TBD | Target: 95+ |
| Pricing | TBD | Target: 95+ |
| Reviews | TBD | Target: 90+ |
| Case Notes | TBD | Target: 95+ |
| Evidence Checklist | TBD | Target: 95+ |
| Demo Form | TBD | Target: 95+ |

## Home-page metric target

| Metric | Broken lab | Fixed target |
|---|---:|---:|
| Performance | 59/100 | 95-100 |
| FCP | 2.4s | < 1.5s |
| LCP | 48.3s | < 2.5s |
| TBT | 0ms | 0-100ms |
| CLS | 0.106 | < 0.05 |
| Speed Index | 27.6s | < 3s |

## Verification checklist

- Home page is rendered by WordPress + Elementor, not a static rewrite.
- Elementor generated CSS files return HTTP 200.
- Hero image has dimensions, responsive sources, `decoding="async"`, and high priority.
- Below-fold images and badge placeholders lazy load.
- No stale generated CSS replacement URL is present.
- No `time()` cache busting is used by fixed theme assets.
- No horizontal overflow at mobile widths.
- Demo form has no submit route, storage, email, webhook, CRM, booking, or contact CTA.
