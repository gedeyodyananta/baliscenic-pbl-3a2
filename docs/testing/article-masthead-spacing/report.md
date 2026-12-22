# Mobile Article Detail masthead

[390 px comparisons for all three articles](comparison-390.jpg)

| Gap | Before at 390 px, nature tips in English | After at 390 px, all articles in both languages |
| --- | ---: | ---: |
| Navigation to Back | 28 px | 24 px |
| Back to category | 20 px | 24 px |
| Category underline to title | 15.4 px | 16 px |
| Title to publication date | 16 px | 16 px |
| Publication date to cover | 117.6 px | 24 px |

The excerpt follows the cover on phones. The 24 px navigation gap starts at the bottom of the shared navigation bar, and the Back link retains its 44 px hit area.

Chromium captured 39 renders across 320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, and 1920 CSS px. All three published articles passed the five gap checks in English and Indonesian at 390 px. Typography and horizontal bounds matched the baseline at 390 px. Masthead bounds matched the baseline at 768 and 1440 px. The captures produced no horizontal overflow or browser console errors. The Back destination, guest and customer drawers, and neighboring Information and Contact navigation passed. A browser fixture with the optional category and excerpt omitted also passed.

All 23 targeted Laravel tests passed. Vite rebuilt and Graphify updated.

## Detail

```text
PRODUCT        PASS · Mobile article spacing matches the supplied measurements
UX             PASS · Back link and guest and customer navigation passed
CONTENT        N/A · Spacing change with existing title, metadata, and excerpt
UI             PASS · Category underline, type, and horizontal alignment verified
DESIGN SYSTEM  PASS · Scoped rules reuse the existing mobile breakpoint and shared components
ACCESSIBILITY  PASS · RYUX reported zero failures and the Back target retains its 44 px height
RESPONSIVE     PASS · 11 widths captured with exact phone gaps and matching tablet and desktop geometry
EDGE CASES     PASS · Both locales and a browser fixture without optional category or excerpt
CODE QUALITY   PASS · 23 targeted Laravel tests, Vite build, and Graphify update
VISUAL QA      PASS · Before and after at 390 px, desktop geometry at 1440 px, and RYUX at 320, 390, 1280, and 1440 px
UNSLOP         PASS · Tightened the masthead with existing elements
FINAL          PASS
```

RYUX repeated existing advisories for shared footer link sizes and contrast, plus the article’s desktop type scale. The measured masthead typography and footer styling stay outside this spacing change.
