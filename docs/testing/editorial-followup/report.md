# Bali Scenic editorial and moderation follow-up

## Changes

- **Privacy and terms.** A continuous Soft Ivory document, compact headings, and the existing compact account footer. The English and Indonesian legal text, including the draft notices, is intact.
- **Travel Editorial Journal.** The article masthead, category underline, navigation, and Back link retain their layout. The body uses a narrower text column, clear section breaks, uncropped inline photos, captions, and a contents disclosure for longer articles with at least three main sections. The admin HTML editor supports the same markup. The beginner guide now gives practical route, temple, water, and ticket guidance. The content migration refreshes only language versions that still match the original bundled copy. [Indonesia Travel temple guide](https://www.indonesia.travel/id/en/travel-ideas/heritage/6-must-visit-temples-in-bali-to-experience-bliss) · [Denpasar Tourism Office visitor guidance](https://pariwisata.denpasarkota.go.id/berita/the-provincial-government-of-bali-issued-an-official-do-and-dont-card-for-foreign-tourist-while-in-bali)
- **Botanical Editorial authentication.** Both customer forms use Krystal Ng’s tropical palm photograph, with a smaller crop for mobile. The photograph is decorative and stored locally. [Photograph and license](https://unsplash.com/photos/dense-palm-fronds-in-tropical-forest-O07o2Cd_vX0)
- **Public reporting and review length.** Report success closes the modal, shows the existing toast, and restores the original scroll offset. Failed submissions keep the modal and draft open. New reviews and resubmissions use a localized 500-character counter and validation. Existing longer reviews remain stored in full.
- **Dashboard.** The KPI layout and calculation rules are preserved. The chart uses a solid Forest Green revenue series and a dashed, darker Muted Sage booking series, with full legends and axis units. Amounts use consistent Rupiah formatting. The destination breakdown expands into readable rows on mobile.
- **Moderation.** Pending, accepted, and rejected reports are distinct from review publication. Acceptance hides the review and logs both actions in the same transaction. Rejection preserves publication, including reviews already hidden or rejected. Historic `dismissed` reports appear as rejected. Historic `resolved` reports are available under **Keputusan lama** because the former action recorded completion without establishing whether the complaint was valid. Existing values and audit history are preserved.

## Scroll reproduction and deployed comparison

When the prior handler ran without the notification global, it returned before preventing native form submission. A local repro followed a POST redirect and moved from 1,861px to 0px. The deployed anonymous destination page served the same JavaScript bytes as the checkpoint. The deployed script responded as JavaScript, and the public HTML specified no-store.

The current local build uses a content-hashed script URL. Chromium verified an in-place POST, modal close, and restoration to the exact offset at 390px and 1440px, with and without the notification global. The fallback presents an inline confirmation when the global is unavailable. The normal HTML success redirect returns to the originating review anchor when JavaScript is unavailable. The deployed comparison used public GET requests.

## Visual comparisons

Admin screenshots use a separate local fixture database.

| Screen | 390px | 1440px |
| --- | --- | --- |
| Privacy Policy | [Before](before-privacy-390.png) · [After](after-privacy-390.png) | [Before](before-privacy-1440.png) · [After](after-privacy-1440.png) |
| Travel and booking terms | [Before](before-terms-390.png) · [After](after-terms-390.png) | [Before](before-terms-1440.png) · [After](after-terms-1440.png) |
| Article body | [Before](before-article-body-390.png) · [After](after-article-body-390.png) | [Before](before-article-body-1440.png) · [After](after-article-body-1440.png) |
| Sign in | [Before](before-sign-in-390.png) · [After](after-sign-in-390.png) | [Before](before-sign-in-1440.png) · [After](after-sign-in-1440.png) |
| Register | [Before](before-register-390.png) · [After](after-register-390.png) | [Before](before-register-1440.png) · [After](after-register-1440.png) |
| Review report form | [Before](before-report-form-390.png) · [After](after-report-form-390.png) | [Before](before-report-form-1440.png) · [After](after-report-form-1440.png) |
| Admin dashboard | [Before](before-dashboard-390.png) · [After](after-dashboard-390.png) | [Before](before-dashboard-1440.png) · [After](after-dashboard-1440.png) |
| Admin report queue | [Before](before-reports-390.png) · [After](after-reports-390.png) | [Before](before-reports-1440.png) · [After](after-reports-1440.png) |

[Review counter](after-review-counter-390.png) · [Article photo and caption](after-article-figure-390.png) · [Expanded destination breakdown](after-dashboard-breakdown-390.png) · [Report validation](after-report-validation-390.png) · [Report confirmation](after-report-success-390.png) · [Accepted report](after-report-accepted-1440.png) · [Rejected report on a hidden review](after-report-dismissed-1440.png)

## Verification

- **Laravel** 219 targeted tests passed, followed by 470 passing tests in the full regression run. The previous failures asserted a retired Lottie reference and old capitalization. Asset tests still cover request and CDN origins. The payment test now checks the visible control, the pending state after reload, and blocked payment while the old instruction remains unverified.
- **JavaScript and build** All 17 JavaScript tests passed. Vite rebuilt and Graphify updated.
- **Browser** Chromium covered 320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, and 1920 CSS pixels. The English and Indonesian editorial layouts, modal and scroll behavior, chart, breakdown, and review limit were checked at 390px and 1440px. Two fresh reports returned HTTP 201. In the admin browser flow, accepting the first report hid the review, and rejecting the second report preserved that state. [Viewport results](viewport-results.json)
- **RYUX** Zero rendered failures. The 16 warnings cover the reused footer’s link sizing and contrast, plus nearby font sizes across the article and shared navigation. The scanner reports the flagged footer links meet WCAG 2 spacing and contrast conditions.

## Detail

```text
PRODUCT        PASS · Verified visitor guidance and existing payment and moderation rules support the changed workflows. Evidence strong · Brief, DESIGN.md, screenshots, tests and public sources
UX             PASS · Legal reading, article navigation, report cancellation and submission, and dashboard drill-down checked
CONTENT        PASS · EN and ID legal copy preserved, bilingual review feedback, Indonesian admin labels, source-backed article updates
UI             PASS · Minimal Document, Travel Editorial Journal, Botanical Editorial, and Operational Simplicity as specified
DESIGN SYSTEM  PASS · Established typography, palette, buttons, account footer, notifications, and layouts reused
ACCESSIBILITY  PASS · Modal focus and Escape, linked validation, chart legend, and responsive table or row labels checked
RESPONSIVE     PASS · Screenshots and overflow checks at every specified width
EDGE CASES     PASS · Duplicate and invalid reports, unavailable notification script, historical report decisions, hidden reviews, and Unicode review length
CODE QUALITY   PASS · Targeted and full Laravel tests, JavaScript tests, Vite, and Graphify
VISUAL QA      PASS · Chromium and RYUX rendered default states and browser interaction states
UNSLOP         PASS · Official tourism references, credited photography, and existing booking totals
FINAL          PASS
```
