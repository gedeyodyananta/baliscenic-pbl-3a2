# Bali Scenic public and admin refinement

## Changes

| Area | Result |
| --- | --- |
| Privacy and travel terms | Shared Natural Editorial document layout with a warm ivory masthead, a consistent reading width, and numbered section headings. Both languages render the existing legal copy. |
| Article Detail | The category, title, date, and introduction sit beside the photograph on desktop and precede it on mobile. The photograph keeps its native proportions. A single Back link returns to Contact or Information according to the entry point. |
| Public forms | Review reports and Contact inquiries submit in place. Submit buttons show progress, shared notifications announce outcomes, validation errors stay with their fields, and retries retain drafts. Standard HTML submission remains available for both forms. |
| Admin login | The shared eye icons align inside the password field. Pointer and keyboard states have distinct feedback and a 44px password control. Initial focus follows the page's natural tab order. |
| Moderation | The dashboard preview previously labeled rejected and unpublished records as pending because both shared the stored pending status. The moderation list's summary also counted all destinations while the list was filtered. The dashboard queue, links, preview, and list now use the same pending scope. Destination-filtered counts follow the selected destination. |
| Public review visibility | An approved record must also have no rejection reason or unpublish timestamp to appear publicly. Homepage reviews, destination reviews, report availability, counts, and rating averages use that rule. Dismissing a report leaves publication intact. The public pages already fetch review data at request time and send no-store headers. |
| Admin operations | Destination management drops review metrics. The customer directory replaces the administrative directory entry points, and the former web routes for managing admin accounts are gone. The CLI can provision the first administrator and rotate an existing password. Existing accounts and customer registration are preserved. |
| Dashboard revenue | The dashboard ranks up to five destinations by gross ticket sales before vouchers. The disclosure and CSV include every ranked destination under the same filters, with gross sales, voucher discounts, payments received, destination share, and Bali Scenic commission in separate fields. Revenue uses paid and completed bookings with verified Midtrans or legacy payment evidence. The existing pricing and commission calculations supply the amounts. |

The legal pages take their hierarchy from the document reference. The article uses the reference's emphasis on title and photography with Bali Scenic's own split layout and original site imagery. The brief and `DESIGN.md` supplied the design direction. [Privacy reference](https://www.ayana.com/bali/privacy-policy/) · [Detail reference](https://www.ayana.com/bali/offers/guidepost-ayana/) · [Offers reference](https://www.ayana.com/bali/offers/)

## Screenshots

Captured from the application against an isolated local fixture database. Admin names and amounts shown in these screenshots are test fixtures.

| Screen | 390px | 1440px |
| --- | --- | --- |
| Privacy Policy | [Before](before-privacy-390.png) · [After](after-privacy-390.png) | [Before](before-privacy-1440.png) · [After](after-privacy-1440.png) |
| Travel & Booking Terms | [Before](before-terms-390.png) · [After](after-terms-390.png) | [Before](before-terms-1440.png) · [After](after-terms-1440.png) |
| Article Detail | [Before](before-article-390.png) · [After](after-article-390.png) | [Before](before-article-1440.png) · [After](after-article-1440.png) |
| Admin login | [Before](before-admin-login-390.png) · [After](after-admin-login-390.png) | [Before](before-admin-login-1440.png) · [After](after-admin-login-1440.png) |
| Dashboard | [Before](before-dashboard-390.png) · [After](after-dashboard-390.png) | [Before](before-dashboard-1440.png) · [After](after-dashboard-1440.png) |
| Review moderation | [Before](before-reviews-390.png) · [After](after-reviews-390.png) | [Before](before-reviews-1440.png) · [After](after-reviews-1440.png) |
| Destination management | [Before](before-destinations-390.png) · [After](after-destinations-390.png) | [Before](before-destinations-1440.png) · [After](after-destinations-1440.png) |
| Customer directory | [Before](before-users-390.png) · [After](after-users-390.png) | [Before](before-users-1440.png) · [After](after-users-1440.png) |

## Verification

Chromium rendered the affected screens and neighboring flows at 320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, and 1920 CSS pixels. No page-level horizontal overflow or browser script errors were detected. The width sweep included the mobile admin sidebar, the open review action menu, the article navigation drawer, and the expanded revenue breakdown. [Public viewport sheet](public-viewport-sheet.png) · [Admin viewport sheet](admin-viewport-sheet.png)

| Flow | States and outcomes checked |
| --- | --- |
| Article and legal pages | English and Indonesian at 390px and 1440px, article entry from Contact and Information, direct URL, Back, account menu, scroll, and static article content with JavaScript disabled. |
| Review reporting and Contact | Pending, success, duplicate report, validation failure, and draft retention. Browser actions kept the page scroll position. Contact delivery used an isolated in-memory mailer. [Report states](report-state-sheet.png) |
| Moderation and ratings | Pending scope and destination filters, approval and rejection, unpublishing, dashboard count updates, demo isolation, rating totals, and dismissal of a report on a published review. |
| Sign-in and admin access | Masked and revealed password by keyboard, visible focus, admin sign-in, retired web routes, customer privilege checks, first-admin provisioning, and password rotation. |
| Dashboard | Empty, fewer than five, more than five, complete breakdown and export, destination and status filters, Bali-time date boundaries, verified payment evidence, and discounted amounts. |

The focused Laravel suite passed 209 tests and 2,123 assertions. All 17 JavaScript tests passed. Vite rebuilt successfully, and Graphify refreshed the code graph. [Viewport run results](viewport-results.json)

## Remaining issues

- The full Laravel suite recorded **464 passed and 4 failed**. Two `AssetOriginTest` assertions expect a Lottie intro asset. One `CustomerReviewEligibilityTest` assertion expects the Indonesian booking heading `Pemesanan Saya`. One `PaymentMethodChangeTest` assertion expects `Change Payment Method`. The full suite was run on the current working tree.
- RYUX reported zero rendered failures and 13 warnings across the four redesigned default states. The warnings cover shared footer link sizing and contrast, close font sizes across shared navigation and reading surfaces, and the existing warm sign-in background. The footer checks met the scanner's WCAG 2 contrast or spacing conditions.
- The current legal text still carries its draft approval notice. Review took place locally and did not include live payment or mail delivery.

## Detail

The RYUX Delivery Gate covers the changed workflows and rendered states.

```text
PRODUCT        PASS · Visitors can read, navigate and report reviews. Admins can review queues and reconcile destination sales against recorded payments. Evidence Strong · brief, DESIGN.md, source, tests and captures · modules read product, UX, UI, design system, frontend, accessibility, forms, interaction, responsive, edge cases, content, imagery, unslop · required not read none
UX             PASS · Back resolves to the originating public page. In-place forms keep the reader's position. The dashboard exposes the full ranking. · no pricing
CONTENT        PASS · Existing legal copy in EN and ID. Operational labels in ID. · open rules on screen none
UI             PASS · Natural Editorial for documents and article reading. Operational Simplicity for admin. · directions shown skipped because the brief set both directions · existing Bali Scenic photography, no new art
DESIGN SYSTEM  PASS · Existing palette, fonts, navigation, footer, Back component, eye icons and site notices used. · icons and components not redrawn
ACCESSIBILITY  PASS · Visible keyboard focus, native form labels and controls, linked errors, and live notifications checked. RYUX rendered scan found zero failures in scope.
RESPONSIVE     PASS · Chromium screenshots and scroll width measurements at all 11 requested viewport widths.
EDGE CASES     PASS · Inline requests cover loading, success, duplicate and error. Dashboard covers populated, fewer than five and empty periods. Pending queue covers populated and empty states. Article supports cover fallback and origin-aware navigation.
CODE QUALITY   PASS · Focused PHP and JS tests and Vite build passed. Full suite failures listed above.
VISUAL QA      PASS · Chromium width sweep and RYUX contact sheet at 320, 390 and 1280 CSS pixels. Scanner warnings documented above.
UNSLOP         PASS · Existing photography, copy, financial fields, customer flows and moderation rules anchor the refinements. Revenue displays use stored booking fields.
FINAL          PASS
```
