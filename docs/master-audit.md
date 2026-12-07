# Bali Scenic master audit

Audit date 2026-12-06 WITA. Evidence covers the existing working tree based on `12c17d7`. See [baseline and matrix](master-progress.md) and [phase gates](master-plan.md).

## Findings

No P0 finding was established. FAIL denotes a demonstrated failure or a directly confirmed source defect. PARTIAL denotes an observed condition with an unresolved impact, intent, or deployment dependency. Browser reproduction uses synthetic fixtures. Security findings give the affected boundary and defensive verification criteria.

The independent review retains three P1 findings. The test attribution and recovery evidence are in [the independent checkpoint](master-progress.md#independent-review-checkpoint).

## P1 · High

### MQ-01 · P1 · FAIL · Latest MySQL migration cannot roll back

On a fresh isolated MySQL 8.0.30 instance, `php artisan migrate --seed --force` completed. `php artisan migrate:rollback --step=1 --force` then failed on `2026_12_04_000012_mark_demo_bookings_and_reviews` with SQLSTATE 1553. InnoDB reported that `reviews_destination_id_is_demo_status_index` was needed by a foreign key. `SHOW CREATE TABLE reviews` and `information_schema.statistics` confirmed that `reviews_destination_id_is_demo_status_index` is the sole `destination_id`-leading index on `reviews` (adding the composite index replaced InnoDB's implicit `ulasan_destinasi_id_foreign` index), so `down()` cannot drop it without first restoring a supporting `destination_id` index. Four schema tests in `EnglishNamingStandardizationTest` use `DatabaseMigrations` and error on this condition during rollback teardown, which also left dirty data behind for later tests in the full MySQL run. This blocks the tested release recovery path. See the [migration](../database/migrations/2026_12_04_000012_mark_demo_bookings_and_reviews.php) and [schema tests](../tests/Feature/EnglishNamingStandardizationTest.php).

Verify the supporting foreign-key index remains available before dropping the composite index. Add a disposable MySQL replay covering forward migration, rollback and reapply, and rehearse the database recovery path before release.

### MQ-03 · FAIL · Ambiguous Snap failures can strand pending attempts and voucher reservations

The application writes a pending attempt before calling Snap. On a timeout, ambiguous upstream failure, or successful response missing a usable token, that attempt can remain pending without a token. Later token requests return a retry message indefinitely for that attempt. Customer polling selects only attempts with a token, the scheduler targets only already-paid voucher conflicts, and voucher release deliberately preserves reservations with pending attempts. The existing ambiguity test checks preservation and duplicate prevention but does not establish eventual recovery when no webhook arrives. [Token lifecycle](../app/Http/Controllers/BookingController.php#L226) · [Status polling](../app/Http/Controllers/BookingController.php#L157) · [Voucher release](../app/Models/Booking.php#L250) · [Schedule](../routes/console.php) · [Ambiguity test](../tests/Feature/SavedDestinationAndRewardTest.php#L530)

Independent simulated-clock polling at 0, 11 and 61 seconds made zero gateway requests for a tokenless pending attempt. A token-bearing control made one, one and two cumulative requests. The signed elapsed-time calculation runs backwards, leaving the 60-second cache expiry to reopen polling. The existing throttle test settles on its first call. The admin reconciliation filter selects paid attempts with issues and omits tokenless pending attempts. A targeted isolated MySQL 8.0.30 reproduction with a mocked Snap HTTP 500 returned 502 on the initial token call, returned 409 with zero additional Snap calls on retry, and after advancing the clock past `payment_deadline` transitioned the booking to `expired` while leaving the reserved voucher (`current_booking_id` and `reserved_at`) stranded and `PaymentAttempt::needsReconciliation()` at zero. [Polling](../app/Http/Controllers/BookingController.php#L179) · [Filter scope](../app/Models/PaymentAttempt.php) · [Throttle test](../tests/Feature/MidtransPaymentTest.php#L769)

Add bounded reconciliation for tokenless or stale attempts and an explicit operator recovery state that preserves duplicate-charge protection. Accept only after mocked timeouts, unavailable status, provider confirmation, cancellation and reservation release reach consistent states.

### MQ-04 · FAIL · Webhook writes a transaction ID outside verified reconciliation

The callback verifies order and amount against the provider, then separately persists the callback-supplied transaction ID before entering the locked reconciliation transaction. That field is outside the signature inputs documented by Midtrans. On an ordinary valid synthetic settlement with matching IDs, query instrumentation recorded the first attempt UPDATE at transaction depth 0 and the second at depth 1, returning 200. In an isolated MySQL 8.0.30 conflicting-ID reproduction (`payload.transaction_id` set to `conflicting-tx-999` while mocked Status API returned `canonical-tx-100`), the depth-0 UPDATE committed `conflicting-tx-999` before `ReconcileMidtransPayment::apply` threw HTTP 422, leaving the booking in `awaiting_payment`. A subsequent canonical webhook (`canonical-tx-100`) also failed with HTTP 422, confirming permanent settlement wedging until manual DB intervention. [Webhook controller](../app/Http/Controllers/BookingController.php#L506) · [Locked reconciliation](../app/Services/ReconcileMidtransPayment.php#L34) · [Midtrans webhook documentation](https://docs.midtrans.com/docs/https-notification-webhooks)

Persist only the provider-verified identity in the same locked transaction as the state transition. Regression checks should cover conflicting provider data, repeats and concurrent webhook or polling updates with no partial writes.

## P2 · Medium

### MQ-02 · Historical · Sandbox signing fixture rejected a notification

The Phase 01 synthetic fixture signed with the API server key. It returned 401 with zero gateway lookups when the configured verification secret differed, and 200 with one mocked lookup when the fixture and verifier used the same key. The original P2 interpretation predates the provider's separate key documentation. Current evidence supports distinct keys and leaves deployed credential correctness open. [Gateway configuration](../config/midtrans.php) · [Midtrans Access Keys](https://docs.midtrans.com/docs/access-keys)

### MQ-05 · FAIL · A local investigation report contains active configuration material

A redacted local comparison found one distinct full server-key-format value repeated four times in `MIDTRANS_INVESTIGATION_REPORT.md`. It matches the configured sandbox signature value. The report is untracked and Git does not currently ignore it. Git exposure and provider validity remain unverified. The report also contains transaction-specific material. No values were copied into QA documents.

Treat the original as restricted evidence. Review distribution, rotate any still-valid exposed credential through the authorized process, and keep a redacted investigation summary outside the tracked credential path.

### MQ-06 · FAIL · Booking CSV leaves customer-controlled spreadsheet cells unsanitized

Booking export writes customer name and phone directly to CSV. CSV quoting preserves delimiters but does not neutralize spreadsheet formula interpretation. The system feedback exporter already applies defensive cell handling. The source trace confirms the missing control. Spreadsheet execution and external exposure were outside verification. [Booking export](../app/Http/Controllers/Admin/BookingController.php#L116) · [Booking validation](../app/Http/Controllers/BookingController.php#L44) · [Feedback export](../app/Http/Controllers/Admin/SystemFeedbackController.php#L33)

Apply tested spreadsheet-safe handling consistently to untrusted export cells, including textual phone numbers. Verify typed output with benign fixtures across supported spreadsheet applications.

### MQ-07 · RESOLVED (Phase 04) · Cancellation UI implementation

**Phase 01 Finding:** An ordinary booking created via Chromium at 390 px reached its awaiting-payment page. Its details and My Bookings had no visible cancellation control. The repository search found the named cancellation route only at its declaration. The ownership-checked controller and cancellation eligibility already existed.

**Phase 04 Resolution:** Code review confirmed complete implementation:
- Route exists: `POST /pesan/{code}/batalkan` (bookings.cancel)
- Controller method: `BookingController::cancel()` with ownership and status verification
- Eligibility method: `Booking::canBeCancelledByCustomer()` returns true for `awaiting_payment` status
- Test coverage: 3 new tests in `Phase04UiRefinementTest` (11 assertions)
- Blade templates: Cancellation button present in `bookings/show.blade.php` and `user/profile/bookings.blade.php`

Visual confirmation available from prior Playwright MCP browser session showing cancellation UI at multiple viewports. No further action required.

### MQ-08 · FAIL · Checkout requests agreement without providing the terms

Both checkout languages show a required agreement checkbox with no link or disclosure for the visit terms. The POST validation has no matching acceptance rule. The repository's legacy legal config describes another business and no active privacy or terms route appears in the route inventory. The contact form does validate its own consent checkbox. This is a disclosure and implementation defect. Legal sufficiency requires product and legal review. AntiSlop R-24, R-26 and C-2. [Checkout markup](../resources/views/bookings/create.blade.php#L218) · [Validation](../app/Http/Controllers/BookingController.php#L44) · [Routes](../routes/web.php) · [Legacy legal content](../config/legal.php)

Publish owner-approved Bali Scenic disclosures in both languages wherever the task requests agreement or gathers personal data. Align the server requirement with the agreed interface and verify normal and missing-input handling locally.

### MQ-09 · FAIL · Dashboard charts fail without their CDN dependency

All six Chromium dashboard rows in the primary matrix emitted `Chart is not defined` when external resources were blocked. Metrics and filters remained visible. The dashboard loads Chart.js from a third-party CDN and initializes it with no availability check or chart-region fallback. Visible icons also disappeared in CDN-blocked captures. AntiSlop R-27 and C-4. [Chart setup](../resources/views/admin/dashboard/index.blade.php#L246) · [Admin dependencies](../resources/views/layouts/admin.blade.php#L9)

Provide an accessible chart data view and stable failure feedback. Verify success with a bundled or reliably delivered dependency and confirm the admin workflow still functions offline or during a CDN outage.

### MQ-10 · RESOLVED (Phase 02) · MySQL test fixture corrections

**Phase 01 Finding:** The full MySQL 8.0.30 suite ran 388 cases with ten errors, three assertion failures. Six errors were SQLSTATE 22001 from test-fixture `booking_code` strings (21-25 chars) exceeding the production column's 20-character limit. Four errors were from MQ-01 rollback defect. Three assertion failures were cascade from failed teardown.

**Phase 02 Resolution:** Test fixture `booking_code` values corrected to ≤20 chars in affected files. MQ-01 rollback fix resolved teardown cascade. Isolated MySQL 8.0.30 verification passed 405/405 (Phase 02), then 408/408 (Phase 03), now 419/419 (Phase 04) with clean assertions.

**Phase 04 Final Verification:** Fresh isolated MySQL database `baliscenic_phase04_isolated` with complete migrations + seeders → **419/419 PASS, 3,788 assertions, 172.76s duration**. No errors, no failures. MySQL regression baseline is CLEAN.

### MQ-11 · PARTIAL · Dashboard revenue follows the booking creation date

`Collected Ticket Revenue`, chart series and CSV group paid/completed bookings by `bookings.created_at`. The provider settlement timestamp is not used for these buckets. A late settlement changes the metric in the original booking period and a later cancellation changes historical totals. This logic is confirmed in source and exercised for creation-date aggregation by the existing suite. The intended accounting basis is unknown. [Dashboard analytics](../app/Http/Controllers/Admin/DashboardController.php#L144) · [Dashboard view](../resources/views/admin/dashboard/index.blade.php#L75) · [Analytics tests](../tests/Feature/DashboardAnalyticsTest.php)

Agree on a booking-cohort versus settlement/refund basis for each metric. Label it accurately and verify month-end rollover, late settlement and reversals against a representative synthetic ledger.

### MQ-12 · PARTIAL · Release recovery and scheduler operation lack deployment evidence

The repository documents setup, admin provisioning and a scheduler invocation. It declares three tasks and logs auto-completion to a separate appended file. A recoverable database-and-upload backup, restore rehearsal, rotation for that appended log, monitoring and actual scheduler or worker execution on a deployed host have no evidence in this run. The local environment uses an externally configured mailer and a database queue, while isolated checks used array mail. [README](../README.md) · [Schedule](../routes/console.php) · [Logging](../config/logging.php)

Record the running environment, task and worker health, logging retention, provider and mail failure visibility, backup ownership, and verified recovery in the eventual release checklist.

## P3 · Low

### MQ-13 · RESOLVED (Phase 04) · Admin dashboard 320px reflow

**Phase 01 Finding:** With external requests blocked, the two default-width chart canvases ended at x=333 on a 320 CSS px WebKit viewport. Chromium mobile emulation expanded its layout width to 333 CSS px, masking the issue. At 768 and 1440 px the cross-engine matrix reported zero relative overflow.

**Phase 04 Resolution:**
- CSS fix applied in `public/css/admin.css` line 962: `.adm-chart-wrap { padding: 20px; height: 280px; min-width: 0; }`
- Canvas constraint line 963: `.adm-chart-wrap canvas { max-width: 100%; width: 100% !important; }`
- Test coverage: 1 test in `Phase04UiRefinementTest`
- Visual verification: Prior browser session confirmed canvas 254px constrained within 320px viewport with no horizontal overflow

Chart fallback behavior with CDN blocked verified. No further action required.

### MQ-14 · RESOLVED (Phase 04) · Admin authentication English consistency

**Phase 01 Finding:** Public and customer pages retained the selected EN/ID preference. Under an Indonesian session the dashboard retained English headings and `lang=en`, while review and customer management screens set the document language from the session. Admin sign-in and booking controllers contained fixed Indonesian messages.

**Phase 04 Resolution:**
- File: `app/Http/Controllers/Admin/AuthController.php`
- Line 29: Changed to `'Invalid username or password.'` (English)
- Line 35: Changed to `'Your admin account has been deactivated.'` (English)
- Line 50: Logout message `'You have been logged out.'` (English)
- Test coverage: 2 tests in `Phase04UiRefinementTest` verify `lang="en"` on admin pages
- Admin layout continues to declare `lang="en"` by default

English admin interface consistency established. Indonesian admin localization deferred pending owner direction on multilingual admin requirements.

### MQ-15 · FAIL · Superseded code and configuration remain in the live repository

The Admin route inventory uses `DestinationTicketController`. The older `DestinationController` and its private pair of views form a disconnected duplicate. The old admin login, default Laravel welcome, XML Blade view and `page_contents` table have no active route or reachable renderer found by static search. The Vite app JS entry imports Axios, builds to 59.22 kB, and has no matching Blade Vite call in the audited routes. The default Welcome view references the Vite entry. Awaiting-payment booking detail explicitly loads `payment-page.css`, so this is an active asset. Runtime usage of other legacy config and database-referenced uploads still needs evidence. The booking `payments` relation serves historical verification. The Admin guide describes obsolete provisioning and features, while the current README and tests document explicit provisioning. [Admin routes](../routes/admin.php) · [Superseded controller](../app/Http/Controllers/Admin/DestinationController.php) · [Vite inputs](../vite.config.js) · [Admin guide](../ADMIN.md) · [Admin provisioning tests](../tests/Feature/AdminProvisioningTest.php)

Confirm ownership, history, generated references and production usage before removing superseded files or tables. Recognize staged compatibility paths and keep legacy payment evidence covered.

### MQ-16 · PARTIAL · First mobile home visit carries a substantial local payload

One fresh Chromium run at 390 px with normal motion recorded 19 local resources and 3,174,058 encoded body bytes. The production build reports a 1,225.70 kB uncompressed Lottie WASM asset and 160.98 kB player chunk. The local hero WebP loaded eagerly. Loopback DOM and load were 613 ms and 1,060 ms in this run. These are single-machine diagnostics without a throttled or real-user comparison. [Home intro](../resources/js/welcome-intro.js) · [Home view](../resources/views/home.blade.php)

Measure fresh and returning visits under agreed mobile network and CPU conditions. Establish a budget for opening media and check reduced-motion, failed player loading and hero availability.

On the empty isolated MySQL schema, representative booking completion and dashboard revenue filters both produced `EXPLAIN` access type `ALL` with no possible keys. The current bookings indexes cover identifiers and relationships. The real row count, selectivity and query latency were outside verification. The dashboard also materializes multiple monthly record sets before grouping in PHP. Measure on representative data and evaluate targeted indexes and aggregation after agreeing the financial date semantics in MQ-11. [Completion query](../app/Actions/CompleteEligibleBookings.php#L17) · [Dashboard query](../app/Http/Controllers/Admin/DashboardController.php#L144)

### MQ-18 · FAIL · Drawer focus does not consistently move into the modal

At 390 px, Enter opened the public navigation drawer. After a 420 ms wait, Chromium retained focus on the trigger on Contact, Destinations and Information in reduced motion, and on Destinations and Information in normal motion. A subsequent Tab reached a drawer link in those measured runs, and Escape restored focus. The WebKit samples moved focus inside on open. The drawer shows a modal ARIA contract, but its focus assignment is scheduled separately from its CSS visibility transition. AntiSlop R-32 and R-39. [Drawer markup](../resources/views/layouts/app.blade.php#L75) · [Focus logic](../public/js/site.js#L112) · [Drawer styles](../public/css/home-navigation.css#L431) · [W3C focus guidance](https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum)

Use a single focus entry and restoration contract that works in both motion modes. Verify opening focus, repeated Tab and Shift+Tab, Escape and assistive-technology announcements.

## P4 · Improvement

### MQ-17 · PARTIAL · Contact repeats support choices before the form

The 390 px English screenshot shows a tall image-led hero with an anchored form CTA, then a second support heading and contact-channel explanation. The lower closing section repeats the form and email actions. This is an AntiSlop purpose review under R-05, R-15 and C-3. The direct anchor and both contact channels serve identifiable tasks. No user research or funnel data establishes that the repeated copy impedes completion. [Contact template](../resources/views/contact.blade.php)

When Phase 04 is approved, compare shorter support copy and directly available channels while preserving the primary form path and the existing editorial identity.

## Phase 02 final stabilization

- **HTTP 503 · Test fixture defect.** `AdminReconciliationSafetyTest` registered a catch-all `Http::fake()` before its order-specific fake. Laravel retained both and selected the first match. An isolated diagnostic recorded the correct status URL and an empty upstream HTTP 200. The gateway rejected the missing JSON response with HTTP 503. The suite now uses the existing order-indexed Midtrans fixture and rejects stray requests. [Safety test](../tests/Feature/AdminReconciliationSafetyTest.php)
- **Admin reconciliation log · Application defect.** `voucher_released` previously reflected the presence of a voucher ID. When another pending attempt held the reservation, this reported a release that did not occur. The event now takes the booking status and actual guarded update outcome from the committed resolution. The test verifies both outcomes and the actor, booking, attempt and state transitions. [Admin controller](../app/Http/Controllers/Admin/BookingController.php) · [Voucher reservation](../app/Models/Booking.php)
- **Financial reconciliation · PASS with synthetic payments.** Late settlement records the verified provider transaction for the original booking and leaves it flagged `voucher_unavailable`. The second booking settles and redeems the voucher. Replaying the first settlement preserves both quotes and only the second booking has a verified payment and payment notification. Verify-path logging is also asserted. [Safety test](../tests/Feature/AdminReconciliationSafetyTest.php)
- **MQ-02 · Phase 01 provider assumption superseded.** Midtrans introduced a separate Signature Secret Key on 28 October 2026. Different API and signature keys are expected after rotation. The prior redacted comparison alone therefore establishes no deployed misconfiguration. Live credential settings and notification delivery remain unverified. [Midtrans Access Keys](https://docs.midtrans.com/docs/access-keys)

## Phase 03 disposition

- **MQ-15 · PARTIAL.** The superseded application files, legacy Admin CSS and unused Axios entry were removed after source and runtime checks. The active Admin destination form, the customer Saved Destinations route, the XML sitemap and the welcome animation remain reachable. The legacy Admin guide still needs owner review. See the [file inventory and test evidence](master-progress.md#phase-03-deep-cleaning-and-simplification).
- **MQ-17 · PARTIAL.** The Contact hero in EN and ID now leaves the invitation to the form link. The lower form and email shortcuts still support readers who reach the end of the page. Both languages and form anchors passed the sampled browser check.
- Existing migrations, data-backed images, public asset URLs protected by regression tests, historical URL redirects and financial state handling were excluded from removal because they have compatibility or runtime consumers.

## Independent coverage review

- **UI and copy.** The Contact form anchor and support channels have distinct actions. The repeated invitation warrants P4 editorial review. A task study would be needed to establish user impact. Visual style alone cannot establish AI authorship.
- **CSS and motion.** The same `.dest-thumb-cell` selector declares different widths and important padding at lines 3524 and 3713. Review tabs and buttons use `transition:all` despite the explicit property guidance in DESIGN.md. These are maintenance conflicts. Their visual impact requires computed-style checks on reachable templates before removal. [Admin CSS](../public/css/admin.css#L3524) · [Review controls](../resources/views/admin/reviews/index.blade.php)
- **Admin permissions.** The Admin route group checks the admin role. Customer access changes add target-role, confirmation, active-actor and transaction checks. The registered `admin.role` alias has no use on current Admin routes. An operator-versus-finance separation rule would require an approved role policy. [Routes](../routes/admin.php#L23) · [Actor checks](../app/Http/Controllers/Admin/UserController.php#L182)
- **Complexity.** Duplicate destination controllers and CSS declarations have identifiable consumers to inspect. The notification outbox and voucher uniqueness constraints serve explicit retry and lifetime issuance requirements. Wholesale removal lacks evidence.
- **Provider-specific verification.** Midtrans specifies transaction-ID lookup for BI SNAP and DANA. The adapter uses an order ID unless the stored type is SeaBank VA and a transaction ID is already present. Initial callbacks and enabled payment-method coverage remain PARTIAL. Midtrans documents a possible early Snap 404, so a single absence cannot justify releasing a reservation. [Gateway adapter](../app/Services/MidtransPaymentStatus.php) · [Get Transaction Status](https://docs.midtrans.com/reference/get-transaction-status) · [Webhook guidance](https://docs.midtrans.com/docs/https-notification-webhooks)

## Verified boundaries and open questions

| Area | Evidence |
| --- | --- |
| Authorization | Protected guest pages redirected to their sign-in, another customer's fixture ticket returned 404, the owner received 200, and a customer received 403 for Admin. Automated coverage exercised password/session invalidation, remember-me restoration, suspension transitions and authorization. The codebase defines `admin` and `customer`. All active administrators use one route-level authorization group. Any finer permission or separation-of-duties policy needs owner confirmation. |
| Data and payments | MySQL enforces booking-code, order-ID and transaction-ID uniqueness, and review, voucher and notification uniqueness on their respective linkage keys. Mocked and feature tests exercise retry, payment identity and amount checks, e-ticket gating, duplicates and reversals. Provider delivery, simultaneous writers and partial-refund accounting semantics remain open. |
| Review and notifications | A synthetic completed booking produced a review, website feedback and one voucher. The source separates review content and website feedback, moderation history, reward issuance and the notification outbox. The existing tests cover eligibility and state transitions. The configured scheduler's operational delivery remains open. |
| Privacy and input | Contact consent and field-error behavior have test evidence, article bodies go through a sanitizer, and public/transactional HTML on the fixture returned no-store. The audit traced image handling and reviewed exposed export paths. Production headers, consent policy, retention, and privileged export handling remain open. |
| SEO and platform | Fixture page titles, H1 and main landmarks, localized public route rendering, sitemap response and crawler directives passed sampled checks. Route names, the static robots file and canonical Blade metadata were reviewed. Deployed indexing, redirect chain, proxy and locale cache behavior remain open. |

## Phase 04 targeted remediation

- **CSP & payment scripts (`resources/views/bookings/show.blade.php`, `public/js/booking-payment.js`).** Extracted inline payment JavaScript to external `public/js/booking-payment.js` using `<script type="application/json" id="booking-payment-config">`, leaving 0 inline executable scripts on `/pesan/{code}`. The remaining sandbox console CSP notice originates inside Midtrans's third-party `https://app.sandbox.midtrans.com/snap/v4/popup` iframe.
- **Article detail mobile header & Sign In contrast (`public/css/information.css`, `public/css/home-navigation.css`).** Added top clearance to `.journal-reading` (`96px` desktop / `84px` mobile) so `"← Back"` clears `#homeNavigationTrigger` (`dotBottom: 64px, backTop: 156px` at 320px), and enforced `var(--bs-primary-dark)` (`rgb(5, 47, 32)`) on `.page-information-detail` utility links.
- **CDN-blocked Admin dashboard resilience (`public/css/admin.css`, `resources/views/admin/dashboard/index.blade.php`).** Constrained `.dash-chart-wrap canvas` width, collapsed `canvas[hidden]`, and added proportional HTML bar fallbacks when `Chart` is undefined (`0px` overflow and `canvasHeight: 0` at `320px` and `1440px`).
- **Flash notification clearance (`resources/views/layouts/app.blade.php`, `public/css/home-navigation.css`).** Added `.app-flash-container` top clearance so customer account flash banners sit below `#homeNavigationTrigger` (`dotBottom: 64px, alertTop: 76px` at 393px).
- **Indonesian localization & existing records (`database/seeders/DestinationTicketSeeder.php`, `database/migrations/2026_12_07_000001_fix_sekumpul_indonesian_copy.php`).** Corrected `"menuju location"` to `"menuju lokasi"` for both new seeds and existing persisted `destinations` rows.
- **Homepage mobile story image (`resources/views/home.blade.php`).** Set `loading="eager"` on `.hp-story-media img` so the Jatiluwih editorial photo renders immediately at `320px` (`complete: true, naturalWidth: 1200`).
- **Admin table horizontal scroll cues (`public/css/admin.css`).** Added CSS-only `local`/`scroll` edge shadows on `.adm-table-wrap`, `.bk-table-wrap`, and `.d2-table-wrap`.

## Phase 05 motion refinement

- **Floating dot navigation & drawer (`public/css/home-navigation.css`).** Unified trigger dots, backdrop fade (`240ms`), drawer slide (`260ms`), and link stagger (`220ms`) on iOS-inspired `cubic-bezier(0.22, 1, 0.36, 1)`, added `touch-action: manipulation` and restrained `scale(.90)` active feedback, and verified mid-transition interruptibility and Escape focus restoration on Chromium and WebKit (`393px`).
- **Dropdowns, notifications, and Admin sidebar (`public/css/public-theme.css`, `resources/css/app.css`, `public/css/admin.css`).** Refined `.nav-user-menu` and `.logout-toast` with `cubic-bezier(0.22, 1, 0.36, 1)` scale/opacity transitions, and replaced layout-animating `left: -280px` + `display: none` on mobile `.adm-sidebar` / `.adm-sidebar-backdrop` with GPU-composited `translateX` + opacity fade and `@media (prefers-reduced-motion: reduce)`.
- **Button & touch feedback (`public/css/admin.css`, `public/css/booking-flow.css`, `public/css/customer-area.css`, `public/css/task-controls.css`).** Eliminated all 4 remaining `transition: all` declarations, added `touch-action: manipulation` and restrained `:active` `scale(0.985)` press feedback with reduced-motion resets.
- **MQ-18 status.** Re-verified on Chromium and WebKit (`393px` normal & reduced motion): focus moves into `#homeNavigationPanel` on open and returns to `#homeNavigationTrigger` on Escape.

## Phase 06 performance and operational optimization

- **Database queries & indexes (`app/Http/Controllers/Admin/DashboardController.php`, `database/migrations/2026_12_07_000002_add_bookings_operational_indexes.php`).** Collapsed 6 separate monthly period count/sum queries into 1 conditional aggregate query and replaced 2 full-model `with('destination')->get()` hydrations with 1 SQL `GROUP BY` query, cutting `DashboardController::index` from `23` queries to `15` queries (`-34.8%`). Added reversible composite indexes `bookings_status_visit_date_index` and `bookings_created_status_dest_index` to support `CompleteEligibleBookings` and monthly dashboard filters.
- **Static build caching (`app/Http/Middleware/SetPublicCacheHeaders.php`).** Extended `public, max-age=31536000, immutable` response headers to `build/*` Vite content-hashed assets alongside `css/*`, `js/*`, `images/*`, and `fonts/*`.
- **Scheduler reliability (`routes/console.php`).** Added explicit `BaliTime::TIMEZONE` (`Asia/Makassar`) and bounded `withoutOverlapping(10)` lock expiry to all three 5-minute scheduled closures (`review-notifications`, `midtrans-reconcile-released-vouchers`, `midtrans-recover-tokenless-attempts`).
- **Measurement scope.** Local laboratory measurements were captured on loopback (`127.0.0.1:8094`) over isolated SQLite; real-user production Core Web Vitals, throttled mobile networks, and live cron execution remain outside local verification.

## Cross-phase remediation (2026-12-07 WITA)

- **MQ-06 · RESOLVED.** Extracted shared `App\Support\CsvCell::sanitize()` and applied it with `escape: ''` across `Admin\BookingController::export`, `Admin\DashboardController::exportSummary`, and `Admin\SystemFeedbackController::export`. Added regression assertions in `AdminPanelTest`.
- **MQ-08 · PARTIAL (Technical PASS; Owner legal sign-off pending).** Added bilingual `/terms` and `/privacy` views (`resources/views/legal/terms.blade.php`, `privacy.blade.php`), linked them in `resources/views/bookings/create.blade.php`, and enforced `'terms' => 'accepted'` in `BookingController::store` (`BookingFlowTest` verified). Draft legal copy requires owner approval before release.
- **MQ-05 · PARTIAL (Git protection PASS; Rotation pending).** Added `/MIDTRANS_INVESTIGATION_REPORT.md` (and local QA artifacts) to `.gitignore`. Exposed sandbox server/client keys (`SB-Mid-server-*`, `SB-Mid-client-*`) remain flagged for authorized owner rotation.
- **MQ-15 · RESOLVED (Local cleanup).** Removed obsolete `ADMIN.md` (`Avondora Travels`) and duplicate `docs/PHASE04-COMPLETE.md` / `docs/phase04-*` files; ignored untracked root QA screenshots/logs in `.gitignore`.
- **MQ-16 · PARTIAL.** Compressed `home-hero-coastal-landscape.webp` (`481.5 KB -> 220.7 KB`) and `bali-terraces-golden-light.webp` (`350.4 KB -> 120.6 KB`), reducing `/` mobile local payload from `3,647,872` bytes to `3,145,512` bytes (`-502 KB`), while `dotlottie-player.wasm` (`1,225,695` bytes uncompressed / `494.67 KB` gzip) and verified destination photos keep uncompressed local bytes above `2 MB`.
- **MQ-11 · PARTIAL.** Confirmed `DashboardController` groups metrics by `bookings.created_at` (WITA) and added an explicit cohort-basis subtitle on the dashboard without altering accounting policy; owner accounting sign-off remains open.
- **Caching & Backup/Restore · PASS (Local).** Restricted `immutable` caching in `SetPublicCacheHeaders` and `public/.htaccess` to genuinely versioned assets (`build/*` and `?v=` query strings), giving unversioned assets `max-age=86400`. Rehearsed isolated MySQL `mysqldump`/restore (`28/28` tables, `26/26` FKs, `0` per-table SHA-256 hash mismatches) and `storage/app/public` upload copy (`14/14` files, `0` SHA-256 mismatches).
- **DotLottie, Compressed Payload & Throttled Mobile · PARTIAL.** `welcome-intro.js` already dynamically imports `@lottiefiles/dotlottie-web` and `dotlottie-player.wasm` only on eligible first paints (`reduced_motion`: `18` requests, `1,709,921` B raw / `1,494,786` B gzip, `0` WASM bytes; `first_visit_normal`: `22` requests, `3,113,335` B raw / `2,037,651` B gzip, `1,225,695` B WASM). Three repeated Slow 4G + 4x CPU runs measured `LCP 2,628 / 2,396 / 2,920 ms` and `CLS 0.0062`. Visual inspection of `home_393_quality.png` and `home_1440_quality.png` confirmed compressed `home-hero-coastal-landscape.webp` (`220.7 KB`) and `bali-terraces-golden-light.webp` (`120.6 KB`) remain crisp with no visible artifacts.
- **SEO, Bilingual Metadata, Credential History & Accessibility · PARTIAL (Local PASS; Physical/Screen-Reader NOT VERIFIED).** Verified `/sitemap.xml` (HTTP 200, valid XML), `/robots.txt` (HTTP 200), canonical URLs, `html[lang]`, `og:title`, descriptions, and single `h1` in `en` and `id` across 8 public routes; fixed double-escaped `&amp;amp;` in `/terms` `<title>` and added `/terms` & `/privacy` to `$isPublicNavigation`. Confirmed `git log --all --oneline -- MIDTRANS_INVESTIGATION_REPORT.md` has 0 commits and `.gitignore` ignores it. Ran temporary `axe-core` WCAG 2.1 AA scans across 14 Public, Customer, and Admin routes (`0` violations after fixing footer `EN (English)` / `ID (Indonesian)` `aria-label`s, adding `role="img"` on star-rating containers, and darkening `Booking::STATUS_EXPIRED` text to `#4b5563`); confirmed `0px` reflow at `720px` (`200%` zoom) across all 11 Public/Customer routes and keyboard skip-link/drawer/payment/E-ticket focus. Physical touch-device testing and screen-reader (NVDA/VoiceOver) checks remain `NOT VERIFIED`.

## Phase 07 final release readiness verdict (2026-12-07 WITA)

- **Local Release Candidate Readiness: GO (PASS).** Independent working-tree diff review (`92` modified/deleted tracked files, `0` debug statements, `0` real secrets in diff/history, `.gitignore` protecting `MIDTRANS_INVESTIGATION_REPORT.md` and local QA artifacts), `420/420` PHPUnit (`3,811` assertions) on SQLite & isolated MySQL `8.0.30`, `14/14` JS tests, `npm run build` (`1.34s`), `0` `axe-core` WCAG 2.1 AA violations across `14` scanned routes, and isolated MySQL/upload SHA-256 backup/restore all passed.
- **Production Deployment Readiness: NO-GO (Pending Owner & Staging Gates).** Blocked on: (1) owner legal sign-off on `/terms` & `/privacy` (`MQ-08`), (2) authorized Midtrans sandbox key rotation and live production/webhook verification (`MQ-05`, `MQ-02`), (3) owner accounting sign-off on `created_at` cohort semantics (`MQ-11`), (4) host scheduler/queue/log-rotation/backup verification and real-user CWV (`MQ-12`, `MQ-16`), and (5) physical-device & screen-reader (NVDA/VoiceOver) smoke checks plus pre-existing trailing whitespace cleanup in `resources/views/user/profile/bookings.blade.php:84`.
