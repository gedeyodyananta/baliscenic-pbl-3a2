# Bali Scenic functional consistency

## Confirmed findings and fixes

| Workflow | Reproduced or observed | Fix |
| --- | --- | --- |
| New report | A valid first submission returned HTTP 201 and appeared in the pending queue. | The browser now requires the explicit creation receipt before it shows success. The server issues the receipt after the database transaction completes. |
| Duplicate report | After a report was rejected, submitting it again returned HTTP 200 and showed a success toast while the original report stayed rejected and the pending list stayed unchanged. | HTTP 200 has a distinct duplicate outcome and displays an informational notice. The unique review and customer constraint stays in place, and different customers can submit separate reports. |
| Failed report | The old handler treated any successful JSON response as success and used a page-level toast for request failures while the dialog was open. | Only the expected report outcomes can close the dialog. Validation, session, and other request errors appear inside the dialog, with the draft retained. AJAX preserves the exact scroll offset, and the native fallback returns to the review anchor. |
| Admin decisions | The legacy workflow recorded completion without a disposition, and repeating an admin decision previously flashed success. | The primary filter contains Menunggu, Diterima, and Ditolak. Historical records have a separate read-only list. A repeated decision gives informational feedback. Out-of-range pages return to the last populated page. |
| Keyboard and submission | Some admin filters and confirmation actions called the raw form submit method. Checkout inputs could trigger implicit submission. | Filters and confirmations use the native validated submit path. Checkout requires activating its submit button and Enter toggles its voucher checkbox. Multiline Enter stays native, and repeated in-flight POSTs from the same page are blocked. |

Accepting a report hides the review and updates the public list, rating average, and count. Rejecting a report preserves the current publication state. Existing statuses and audit events stay in the database as recorded.

## Environment

- Tested website and admin using separate Chromium sessions and an isolated SQLite copy. At both `127.0.0.1` and `localhost`, report actions followed the current browser origin, the served JavaScript matched the file and the hash in the page, and public HTML used `no-store`. Session and CSRF checks remain in place.
- Verified a production-mode local process accepted its configured `APP_URL` hostname and generated HTTPS links with a trusted loopback proxy. Its session cookies had Secure, HttpOnly, and SameSite=Lax attributes. Laravel asset-origin tests cover request-origin assets and an explicit CDN origin. A production public GET returned HTTP 530, so deployed scripts, proxy and cookie settings, database connectivity, and authenticated behavior remain unverified. Databases were kept separate.

## Verification

- Chromium at 390 and 1440 px followed reports from two customers into the same admin queue. The dashboard count went from 1 to 3 and returned to 1 after decisions. Rejecting a report preserved the 4.5 average across two eligible reviews. Accepting a report reduced it to 4.0 across one, and rejecting the second report on the hidden review preserved that result. The browser restored the original scroll offsets at both widths.
- Exercised real HTTP 422 and 419 responses and a simulated HTTP 200 response without a report receipt. The modal stayed open, retained the draft, and showed an inline error. Native HTML fallback, customer and admin login, registration, destination and admin search, admin filter changes, voucher toggling, contact submission, newlines, checkout duplicate protection, and destructive-action cancellation also passed.
- Rendered the reporting dialog and admin pending and history views at 320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, and 1920 px with no horizontal overflow. Rechecked all three published articles. Their mobile gaps measured 24, 24, 16, 16, and 24 px in English and Indonesian at 390 px, with matching desktop geometry at 1440 px. [Article spacing comparison](../article-masthead-spacing/comparison-390.jpg)
- 155 targeted Laravel tests and 12 targeted JavaScript tests passed. Two focused Laravel tests passed again after the final history template adjustment. Vite rebuilt and Graphify updated.
- RYUX found no failures on customer sign-in, admin sign-in, or Article Detail. Its Contact scan reported contrast warnings and failures for the existing navigation over the photograph, plus shared footer and story-card advisories. Chromium captures showed the navigation over its photograph and the contact form passed the keyboard and submission checks.

## Detail

```text
PRODUCT        PASS · Separate customers and administrators exercised the reporting workflow
UX             PASS · Four report outcomes, unchanged reading position, keyboard submission, and consequential action confirmations checked
CONTENT        PASS · Primary Indonesian labels and factual history explanation
UI             PASS · Existing report dialog, notices, and admin form controls reused
DESIGN SYSTEM  PASS · Existing controls, type, colors, and responsive arrangements
ACCESSIBILITY  PASS · Scoped controls, keyboard and dialog feedback checked · existing Contact header scan findings recorded
RESPONSIVE     PASS · 11 widths checked for the report dialog, pending list, and history
EDGE CASES     PASS · Duplicate and expired requests, a malformed receipt, stale decisions, historical records, and hidden reviews
CODE QUALITY   PASS · Targeted Laravel and JavaScript checks, Vite build, and Graphify update
VISUAL QA      PASS · Chromium interaction states and RYUX scans · existing Contact findings documented
UNSLOP         PASS · Each notice reflects its actual result
FINAL          PASS for local functional scope · authenticated production behavior unverified
```
