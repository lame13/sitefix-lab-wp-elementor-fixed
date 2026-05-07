# Elementor Fix Map

| Broken Elementor issue | Fixed version |
|---|---|
| Stale/missing generated Elementor CSS | Cleared and regenerated Elementor CSS/data |
| Cache conflict serving old styles | Purged WP/server/CDN cache after regeneration |
| Oversized eager hero image | Optimized responsive hero image with dimensions |
| Mobile overflow at narrow breakpoints | Rebuilt widths, wrapping, and mobile container rules |
| Heavy repeated widget/card layout | Reduced nesting and moved full grids to relevant pages |
| Badge/review wall loaded globally | Loaded only on the Reviews page or below fold |
| Add-on-like global bloat | Removed global widget stubs and conditionalized assets |
| Unstable layout/CLS | Reserved image/container dimensions |
| Weak visual hierarchy | Cleaned Elementor containers and spacing |
| Demo form could look like contact | Kept local-only dummy form with no submission route |

The fixed version clears stale Elementor files, regenerates current post CSS, removes the optimizer conflict, and then purges page/server/CDN cache in the correct order.
