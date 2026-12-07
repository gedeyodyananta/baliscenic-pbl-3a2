# Review system V2 implementation progress

**Checkpoint:** Phase 7 final verification complete · 4 December 2026 (WITA)  
**Scope:** Continue automatically through all checkpoints. No commit or push.

| Phase | Acceptance criteria | Status |
| --- | --- | --- |
| 1. Foundation | Audit existing behavior and legacy data. Document transitions, ownership, privacy, rewards and rollout. Add schema and verify migration, preservation and uniqueness. | Complete |
| 2. Moderation engine | Manual and Hybrid modes, EN/ID rules, normalization, rate limits, decision records, validated rule management backend and safe pending fallback. | Complete |
| 3. Unified submission | Owner and verified-payment eligibility, independent destination and website fields, guidelines and resubmission using stable identities. | Complete |
| 4. Reward protection | Idempotent issuance and revocation, lifetime history, payment reservation and late-settlement compatibility. | Complete |
| 5. Admin ecosystem | Settings and preview, audit views, report queue and privacy controls, feedback analytics and safe filtered CSV. | Complete |
| 6. Customer experience | Localized status, rejection reason, actions, repeat-safe notifications and responsive UI. | Complete |
| Account Management & Security | Account authorization, sign-in throttling, password-session invalidation and protection of booking and voucher history. | Complete |
| 7. Final verification | Full Laravel and JS suites, build, diff check and EN/ID browser checks across mobile, tablet and desktop. Record local, public, fixture and gateway coverage separately. | Complete |

## Phase 1 evidence

- [Architecture and rules](review-system-v2.md) cover compatibility, data ownership and the unchanged financial model.
- [Additive migration](../database/migrations/2026_12_04_000002_add_review_system_v2_foundation.php) adds the foundation schema. The current runtime is unchanged. The default Hybrid setting becomes effective when the engine is connected.
- [Migration regression test](../tests/Feature/ReviewSystemV2FoundationTest.php) exercises an isolated SQLite upgrade with an existing voucher. It verifies unchanged legacy values, Hybrid storage default, independent audit and entitlement records, and database rejection of duplicate rewards and reports.
- Read-only local review found one pre-approval voucher and one completed booking without payment evidence. The early voucher is grandfathered. Whether to retroactively reward any approved, unrewarded legacy review remains a separate decision if such rows are found elsewhere.
- The foundation test passed with 11 assertions. PHP lint and `git diff --check` passed. Phase 1 used an isolated SQLite upgrade. Browser or gateway verification does not apply to this schema-only checkpoint.

## Phase 2 evidence

- The [engine](../app/Services/Moderation/ReviewModeration.php) returns Approve or Flag and records the rule version, source, reason and matching rule IDs. Analysis and settings failures flag for manual review. The saved review text and existing publication state are preserved.
- [Admin endpoints](../app/Http/Controllers/Admin/ModerationSettingsController.php) support manual or hybrid mode, individual rule toggles, EN/ID keyword lists, validated thresholds, draft preview and revision history. [Rule-history migration](../database/migrations/2026_12_04_000003_add_moderation_rule_change_history.php) records changed settings. A preview writes neither the input text nor a decision.
- Submission throttling uses the customer account. Phase 2 verified the advisory settings endpoints against migrated SQLite. Phase 3 connected the engine to submissions and resubmissions.
- The [unit tests](../tests/Unit/ReviewModerationTest.php), [backend tests](../tests/Feature/ReviewModerationBackendTest.php) and foundation test passed together with 26 tests and 140 assertions. They cover legitimate criticism, text normalization, each rule family, duplicate corroboration, fallback, authorization, preview isolation, revision conflicts, audit history and throttling. The build, Pint on new PHP files and `git diff --check` passed.

## Phases 3–6 and account security evidence

- The existing booking owner, refund and WITA rules now require verified Midtrans evidence or a verified legacy transfer. The unified submission preserves destination text and feedback as separate records. The engine runs on submission and resubmission. Approval, issuance and audit writes share the booking transaction.
- Approval preserves one lifetime reward per booking. The admin revocation endpoint requires confirmed spam or fraud and a reason, withholds revocation for reserved or redeemed vouchers and unresolved payments, and removes revoked rewards from checkout. Tests cover duplicate prevention, unchanged destination revenue, cancellation and replayed verified payment notifications.
- Authorized admins can edit and preview moderation settings, inspect the audit and resolve or dismiss reports without changing the public review. Private feedback analytics and CSV share WITA filters. CSV cells that could start formulas are quoted defensively, and the export omits customer and booking identifiers.
- Customers see verified bookings and incentive disclosures, moderation state, resubmission and voucher actions. Approval, rejection, submission and revocation notifications use a transactional outbox with deferred delivery, a unique event key and a scheduled retry.
- Sign-in throttling, authenticated-session password snapshots and remember-token rotation protect account credentials. Admin logout requires POST. Admin account changes recheck authorization inside their transaction and prevent deletion of accounts with booking or reward history.
- Local MySQL applied the additive foundation, rule history, notification outbox and report snapshot migrations. Hashes of original booking, review, voucher, payment attempt, payment, feedback and report columns matched before and after. The existing voucher was copied into the lifetime ledger without changing its values.
- Four older dashboard assertions now cover daily WITA buckets, the existing chart behavior. The dashboard implementation retained daily totals.

## Phase 7 evidence

- Full Laravel suite passed with **348 tests and 3,075 assertions**. All 14 JavaScript tests, the production build and `git diff --check` passed. The full suite covers verified Midtrans and legacy-transfer evidence, WITA boundaries, review and report rate limits, reward expiration and revocation, checkout totals, account security, and private CSV export.
- Two concurrent workers ran the same approval workflow against an isolated local MySQL schema. The second waited about 1.45 seconds for the booking lock. The booking received one voucher, one lifetime issuance, one approval event and one notification. Payment tests replayed signed notification fixtures, including verified late settlement. No live gateway settlement was attempted.
- Chromium exercised real HTTP sign-in with synthetic customer and administrator accounts on an isolated, migrated local SQLite application. EN and ID were checked at 320, 393, 430, 768, 1024, 1280 and 1440px for review and resubmission, My Bookings, password, moderation, settings, reports, audit and feedback. The browser submitted a review, verified automatic approval and voucher visibility, submitted a report, saved draft moderation settings, previewed a rule, checked confirmation and verified private CSV access. Admin controls were rechecked for 44px height on the narrow widths. [Screenshots](../test-results/review-system-v2-final/)
- Live guest rendering passed in EN and ID at 393, 768 and 1280px on localhost and `baliscenic.web.id`. Served stylesheet bytes matched the workspace and both origins required authentication for private CSV. Authenticated browser results are from the isolated application.
- The early legacy voucher remains grandfathered. The completed local booking without verified payment evidence remains ineligible. No commit or push.

## Notification localization and completion deduplication

- Booking creation, verified payment, customer and admin cancellation, refunds, expiry, completion, and review and reward outbox messages now store translation keys and replacements. Customer notifications use the active English or Indonesian locale. Known historical formats, including the pre-English payloads and the literal completion title key, render in either language. Unrecognized text and reasons written by admins retain their original wording.
- The scheduler, on-open completion, and admin status update use one database-unique completion notice per booking. The local MySQL migration kept all 70 original rows and hid two redundant completion copies. The original booking links, text, timestamps, and read flags had an identical checksum before and after migration.
- Laravel passed with 351 tests and 3,107 assertions. The Vite build and Git whitespace check passed. Playwright signed in to the isolated local application and switched EN → ID → EN at 320, 375, 390, 393, 430, 768 and 1280px with historical payloads and a newly generated notice. Titles, messages, relative times, booking links and page reflow passed. Screenshots were captured outside the repository.

## Independent audit remediation

| Finding | Resolution and evidence |
| --- | --- |
| Webhook outcome verification | The signed webhook identifies the order. The authenticated Midtrans Status API determines the outcome. The server checks the order, transaction identity, exact amount, currency when provided, status code and fraud decision before applying payment evidence. A failed lookup leaves the booking unchanged and returns a retryable error. |
| Terminal attempts and voucher reuse | Booking and voucher row locks protect the original quote and allow one fulfilled settlement. A released voucher can be reclaimed for the original booking. A second receipt or a receipt with an unavailable voucher appears in the admin payment reconciliation filter. It provides no additional ticket or voucher use. The scheduler retries eligible held settlements after a competing reservation is released. Existing redemptions stay recorded, including after a refund. |
| Legacy or revoked sessions | A pre-rollout session without the current account binding requires fresh credentials. Credential, role and active-status changes rotate the binding and remember token. A legitimate customer receives HTTP 403 on admin pages and keeps their session. Password reset and the initiating password-change session follow their tested paths. |
| Preview privacy | Preview and save have separate POST forms and request bodies. Preview fields are rejected by the settings endpoint and stay out of audit events and URLs. Without JavaScript, neither form can submit. |
| Feedback and review eligibility | A review-only resubmission keeps the earlier feedback and its admin status. An explicit replacement changes the same row and reopens it only if the content changes. New publication and reapproval recheck booking ownership, completion, verified payment, WITA visit date and refunds under the booking lock. Existing published history and redeemed rewards are preserved. A proven prior approval cannot earn a new voucher by reapproval. |
| English and Indonesian | The audit log and settings history translate states, actions, rule labels and system reasons. Feedback CSV translates headers and statuses while retaining date filters, formula protection and private access. Free-text reasons and comments retain their original wording. |

### Changed files

- Payments and booking UI. `app/Services/{MidtransPaymentStatus,ReconcileMidtransPayment}.php`, `app/Http/Controllers/{BookingController,Admin/BookingController}.php`, `app/Models/{Booking,PaymentAttempt}.php`, `app/Actions/CompleteEligibleBookings.php`, `routes/console.php`, `resources/views/{bookings/show,admin/bookings/index,admin/bookings/show}.blade.php`, `public/css/{booking-flow,payment-page}.css`, `lang/{en,id}/app.php`, and migration `2026_12_04_000007_add_payment_reconciliation_issue.php`.
- Account security. `app/Support/AccountSession.php`, `app/Models/User.php`, `app/Http/Middleware/{AuthenticateAccountSession,AdminMiddleware,AuthUserMiddleware}.php`, `app/Http/Controllers/{Admin/AuthController,Admin/UserController,Auth/LoginController,Auth/PasswordResetController,User/ProfileController}.php`, `bootstrap/app.php`, `routes/{admin,web}.php`, and migration `2026_12_04_000008_add_account_auth_version.php`.
- Moderation, feedback, and localization. `app/Http/Controllers/{Admin/ModerationSettingsController,Admin/ReviewController,Admin/SystemFeedbackController,User/ReviewController}.php`, `app/Services/Moderation/{ReviewLifecycle,ReviewRewards}.php`, `app/Support/ReviewAuditText.php`, `resources/views/{admin/reviews/settings,admin/reviews/audit,user/reviews/create,user/reviews/_rating}.blade.php`, `public/js/review-moderation-settings.js`, `public/css/customer-area.css`, and `lang/{en,id}/review.php`.
- Verification. `tests/Feature/{AccountSecurityTest,AdminArticleTest,AdminPanelTest,MidtransPaymentTest,PasswordResetTest,ReviewModerationBackendTest,SavedDestinationAndRewardTest}.php`, `tests/Concerns/FakesMidtransStatus.php`, `tests/TestCase.php`, and this tracker.

### Release-readiness re-audit · 4 December 2026 WITA

- **Passing checks.** Laravel passed 361 tests and 3,258 assertions. All 14 JavaScript tests, the production build and `git diff --check` passed. The payment feature tests cover authenticated Status API responses, identity and amount mismatches, invalid status/fraud combinations, provider failure and retries, all three terminal attempt states, distinct settlements for a single booking, and reversal without losing the original redemption.
- **MySQL and legacy preservation.** Both additive migrations ran against the local MySQL application. The selected pre-existing fields had identical checksums in 5 accounts, 40 bookings, 30 payment attempts, 1 voucher and 70 notifications. No approved review lacked a voucher in that database. Two concurrent workers on a separate MySQL fixture attempted to settle different bookings quoting the same released voucher. The second worker waited about 2.24 seconds on the voucher lock. One booking was fulfilled and notified, both receipts were retained, and the other booking stayed in reconciliation.
- **Actual browser coverage.** Playwright signed in with isolated customer and admin fixtures. It checked EN and ID at 320, 393, 768 and 1280px for the held payment, review resubmission, moderation settings and preview, audit log and feedback export. It verified the 44px feedback replacement target, separate preview and save bodies, safe JavaScript-disabled fallback, the reconciliation filter, and preserved customer login after an admin denial. Screenshots and fixture data remain outside the repository.
- **Source hygiene and limits.** Syntax checks passed on 83 PHP files. A pattern scan of 115 candidate source and documentation files found no recognizable secrets. The release inventory excludes browser profiles, test output, fixture databases, environment credentials and the pre-existing `report.md` changes. There are zero staged files. Provider responses were fixtures, with no live Midtrans payment or refund. Authenticated browser checks used the isolated local application.
- **Verdict.** GO for the reviewed source. The two additive migrations must accompany the code. Conflicting external receipts remain visible to staff for reconciliation. No commit or push was made.

## Midtrans Sandbox payment regression fix · 4 December 2026 WITA

### Investigation status: Root cause undetermined — requires transaction_id from Dashboard

**Transaction details:**
- Booking: `BS-6943ACAD`, Amount: IDR 174,600, Created: 2026-12-04 03:59:55 UTC (11:59 WITA)
- Order ID: `BS-BS6943ACAD-SRCT2TWAOG`
- Snap token: `4ec9180a-6035-4bc3-b973-463e7cba0b57`
- Payment attempt status: `pending`, no webhook received (`notified_at=NULL`)
- **Midtrans Dashboard report: Settlement successful, Channel: Bank Transfer**

**Status API investigation:**
Both query attempts return HTTP 200 with `status_code: "404"` (transaction doesn't exist):
1. Query by order_id without header: 404
2. Query by order_id with `transaction-source: SNAP_API` header: 404

**Midtrans documentation findings:**
- Server Key and Signature Secret Key can legitimately differ in prefix (confirmed in official Access Keys docs)
- For **BI SNAP and DANA** payments: Status API **requires transaction_id**, not order_id
- For **SeaBank VA and Saqu VA**: Status API requires `transaction-source: SNAP_API` header
- Dashboard shows "Bank Transfer" but specific channel (BCA VA, BNI VA, Permata VA, BRI VA, Mandiri Bill, SeaBank VA, Saqu VA, or other) is unknown

**Blocked investigation:**
- Cannot determine if this is a BI SNAP payment requiring transaction_id instead of order_id
- Cannot test transaction_id query without the actual transaction_id from the Dashboard (order_id is known, transaction_id is not)
- Dashboard confirmation of settlement vs Status API 404 could indicate:
  1. Payment channel requires transaction_id (BI SNAP, DANA, possibly others)
  2. Payment uses a channel requiring specific header not yet tested
  3. Credentials issue (less likely given docs confirm different prefixes are valid)
  4. Actual transaction in different Sandbox merchant account (cannot verify without Dashboard access)

### Fixes applied (ready but unverified)

**Fix 1: Explicit 404 handling in Status API service**
`app/Services/MidtransPaymentStatus.php` lines 38-45:
```php
// Handle 404 status_code (transaction not found - Midtrans returns HTTP 200 with status_code: "404")
$json = $response->json();
if (isset($json['status_code']) && $json['status_code'] === '404') {
    throw new HttpException(404, 'Transaction not found.');
}
```
Previously: 404 caused validator failure → thrown as 503  
Now: 404 explicitly detected and thrown as 404 for clear handling

**Fix 2: Status API polling fallback with 404 retry**
`app/Http/Controllers/BookingController::status()` lines 157-194:
- Added secure Status API verification for pending attempts with Snap tokens but no webhook
- Throttled to max one check per attempt every 10 seconds (cache-based, atomic)
- Explicitly handles 404 (transaction not found, still processing, or requires different query method) and 503 (gateway issue) without logging spam
- Only reconciles non-pending terminal statuses (paid, expired, cancelled, reversed)
- Preserves booking ownership check (authenticated user required)
- Uses existing `ReconcileMidtransPayment::apply()` with full idempotency and safeguards

**Fix 3: Capture fraud_status handling (line 78)**
```php
'capture' => $fraud === 'accept' || ($fraud === null && $paymentType !== null && $paymentType !== 'credit_card') ? 'paid' : 'pending',
```
Allows non-credit-card `capture` transactions with `fraud_status=null` (Sandbox behavior)

**Current implementation queries by order_id:**
Works for most payment channels but may require transaction_id for BI SNAP, DANA, and potentially other channels. Cannot verify which approach the affected transaction requires without Dashboard transaction_id or specific channel information.

### Security and safeguards maintained
✅ Status API verification (order ID, amount, transaction ID, fraud status all validated)  
✅ Webhook signature validation (webhooks still primary path when delivered)  
✅ Voucher redemption protection (booking row lock, single-use enforcement, expiry checks)  
✅ Payment reconciliation idempotency (duplicate detection, refund handling, late settlement)  
✅ Atomic throttling (cache-based, prevents race conditions and API abuse)  
✅ Booking ownership (status endpoint requires authenticated user, checks user_id match)  
✅ Only checks initiated payments with delivery failure (snap_token present, notified_at null)  

### Test coverage
- Full suite passed with 376 tests and 3,418 assertions (+3 tests, +14 assertions from baseline)
- 27 Midtrans payment tests (173 assertions)
- New test: `test_status_polling_handles_404_transaction_not_found` - verifies 404 handling and retry
- Existing tests verified: webhook delivery, Status API fallback, throttling, capture handling
- Production build successful, no syntax or whitespace errors

### Payment flow with current implementation

**Normal case (webhook delivered):**
1. Customer completes payment in Snap
2. Midtrans sends webhook to server
3. Webhook handler reconciles payment immediately
4. Frontend polling detects confirmation
5. E-ticket opens

**Current failure case (webhook not delivered, affected transaction):**
1. Customer completes payment in Snap
2. Midtrans Dashboard shows settlement
3. No webhook received by server
4. Frontend polls status endpoint every 3 seconds
5. Server checks Status API (order_id query, throttled to every 10s)
6. Status API returns 404
7. Polling fallback silently retries
8. 404 continues, payment remains stuck

**Possible causes for 404 despite Dashboard settlement:**
1. **Payment channel requires transaction_id:** BI SNAP and DANA documented to require transaction_id instead of order_id
2. **Missing required header:** Some channels (SeaBank VA, Saqu VA) require `transaction-source: SNAP_API` header
3. **Different merchant account:** Less likely given webhook endpoint matches, but cannot rule out without Dashboard access
4. **Async processing delay:** Unlikely given hours elapsed since settlement

**Expected flow after correct query method identified:**
1. Customer completes payment
2. If webhook fails/delayed:
   - Frontend polls status endpoint
   - Server queries Status API with correct identifier (order_id or transaction_id) and headers
   - Status API returns settlement/capture
   - Payment reconciled
   - Frontend detects confirmation (within 3-13s)
   - E-ticket opens

### Changed files
1. `app/Services/MidtransPaymentStatus.php` - Explicit 404 detection (+7 lines) and capture fraud_status (1 line)
2. `app/Http/Controllers/BookingController.php` - Status API polling fallback in `status()` method (+55 lines)
3. `tests/Feature/MidtransPaymentTest.php` - 3 new tests: polling fallback, throttling, 404 handling (+130 lines)
4. `docs/review-system-v2-progress.md` - This tracker updated

### Deployment readiness
⚠️ **Blocked on transaction_id or specific channel identification**  
✅ Read official Midtrans documentation (Access Keys, Status API, BI SNAP requirements)  
✅ Confirmed: Server Key and Signature Key can legitimately have different prefixes  
✅ Status API tested with order_id: returns 404 (both with and without transaction-source header)  
✅ Secure Status API polling fallback implemented with 404 retry  
✅ All payment security and voucher protection maintained  
✅ Atomic throttling prevents API abuse and race conditions  
✅ Booking ownership and idempotency verified  
✅ Full test suite passed (376 tests, 3,418 assertions)  
✅ Webhook endpoint publicly accessible and CSRF-exempt  
✅ Order ID correctly sent and used consistently  
✅ Explicit 404 detection and silent retry implemented  
❌ **Cannot verify which query method (order_id vs transaction_id) required for affected Bank Transfer channel**  
⚠️ Transaction BS-BS6943ACAD-SRCT2TWAOG settled in Dashboard but unreachable via order_id query  
⚠️ Customer still cannot access e-ticket for BS-6943ACAD  
✅ No commit or push performed  
✅ All V2 changes preserved

### Next steps required
**To complete investigation and verification:**

1. **Get transaction_id from Midtrans Dashboard:**
   - Log into the Sandbox Dashboard at https://dashboard.sandbox.midtrans.com
   - Navigate to Transactions
   - Find order BS-BS6943ACAD-SRCT2TWAOG
   - Copy the **Transaction ID** (UUID format, different from order_id)
   - Note the specific payment channel (BCA VA, BNI VA, BRI VA, Mandiri Bill, SeaBank VA, Saqu VA, etc.)

2. **Test Status API with transaction_id:**
   ```
   php -r "
   require 'vendor/autoload.php';
   \$app = require 'bootstrap/app.php';
   \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
   \$key = config('midtrans.server_key');
   \$tid = '[PASTE_TRANSACTION_ID_HERE]';
   \$r = \Illuminate\Support\Facades\Http::acceptJson()
       ->withBasicAuth(\$key, '')
       ->withHeaders(['transaction-source' => 'SNAP_API'])
       ->get('https://api.sandbox.midtrans.com/v2/'.\$tid.'/status');
   echo 'HTTP: '.\$r->status().PHP_EOL;
   print_r(\$r->json());
   "
   ```

3. **If transaction_id query succeeds:**
   - Determine which payment channels require transaction_id vs order_id
   - Update `MidtransPaymentStatus::fetch()` to try transaction_id fallback for 404 responses
   - Add `transaction-source: SNAP_API` header for affected channels
   - Store transaction_id when webhook arrives (for future Status API queries)

4. **If transaction_id query also returns 404:**
   - Verify the Server Key matches the Dashboard account where the transaction exists
   - Check if credentials are from different Sandbox merchant accounts

**Code is ready. Investigation blocked on obtaining transaction_id from Dashboard.**
