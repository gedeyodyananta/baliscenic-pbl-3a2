# Bali Scenic review, feedback, and rewards V2

The approved workflow keeps the existing editorial identity and admin design system in [DESIGN.md](../DESIGN.md). English is the default and Indonesian is available. Delivery is divided into seven checkpoints. The [progress tracker](review-system-v2-progress.md) records which behavior is active.

## Starting point

| Area | Current implementation | V2 work |
| --- | --- | --- |
| Review and feedback | [Customer review controller](../app/Http/Controllers/User/ReviewController.php) accepts one submission and stores separate records. Booking ownership, completed status, refund state and the WITA visit date are checked. | Require verified payment evidence, centralize submission and decision handling, add verified-booking disclosure, and rerun moderation on resubmission. |
| Moderation | [Review Moderation](../app/Http/Controllers/Admin/ReviewController.php) supports manual approval, rejection with reason, unpublishing and soft deletion. Unpublishing currently returns a review to pending. | Distinguish unpublished, add the local hybrid engine and preserve decision history. |
| Rewards | Approval already uses a booking lock and creates one account-bound voucher. The voucher table uniquely indexes both review and source booking. [Checkout pricing](../app/Services/BookingPriceCalculator.php) and [payments](../app/Http/Controllers/BookingController.php) use the stored discount and booking totals. Voucher codes appear only in admin records. | Add an independent lifetime issuance record and narrow revocation workflow without changing payment reconciliation or historical amounts. |
| Admin and notifications | Separate admin feedback list, rating summary, filters, pagination and status updates already exist. Approval and rejection use stored in-app notifications. | Add trend and status analytics, filtered export, reports and idempotent post-commit delivery. |

## State and ownership

- Eligible submissions require an authenticated booking owner, completed status, payment evidence, an eligible visit date in Asia/Makassar, and no refund. Use the existing verified Midtrans payment check. For legacy manual payments, accept a valid payment record with a verification timestamp once covered by the eligibility tests. Completion status alone does not establish payment. Each booking retains one review identity, including after soft removal.
- The destination rating and comment are required. Website rating is required and website comment is optional. Store website feedback once per booking in `system_feedback`, with customer ownership derived from the originating booking. Update the same feedback record on resubmission. Keep feedback independent of publication, rejection, deletion, reports, and rewards. Persist and display it only through authorized admin workflows.
- Keep the existing persisted pending and approved values for compatibility. A pending row with a rejection reason represents **Rejected**. The new nullable `unpublished_at` distinguishes **Unpublished** from a review awaiting moderation. Set and clear the associated fields together. Existing records with neither marker retain their former state.

| Starting state | Action | Result |
| --- | --- | --- |
| Eligible booking with no active review, or Rejected | Owner submits | Reuse any existing review identity and run moderation. The result is Pending or Approved. |
| Pending | Authorized admin approves | Approved. Evaluate lifetime reward eligibility in the same transaction. |
| Pending, Approved or Unpublished | Authorized admin rejects with an explanation | Rejected. Show the reason to the owner and enable eligible resubmission. |
| Approved | Authorized admin unpublishes | Unpublished. Keep any issued reward. |
| Unpublished | Authorized admin reapproves | Approved. Check the independent issuance record before issuing. |
| Any active review | Authorized admin confirms removal | Soft removed. Preserve feedback, reports, events and lifetime entitlement. |

Only Approved reviews enter public queries and destination rating aggregates. Public review disclosures identify verified bookings and incentivized reviews from actual evidence. Guidelines welcome criticism and explain publication, private feedback, prohibited content and reward conditions. Reuse the current task controls, status styling, form validation and focus behavior. Leave wishlist and floating navigation unchanged.

## Moderation and reporting

- Manual mode queues every submission. Hybrid is the default once the engine is wired. Analyze a normalized copy of destination review text using local EN/ID rules. Preserve the original text for review and publication. Website feedback never enters moderation.
- Use whole-token or phrase matching, controlled deobfuscation, link checks, repetition and promotional signals. Combine duplicate text with other evidence before flagging. Rate-limit submissions per account. Low ratings, negative sentiment and short legitimate reviews are not grounds for flagging. Automated decisions are Approve or Flag. Engine failures queue manual review.
- Store mode, validated rule configuration and revision in `review_moderation_settings`. A preview runs the draft rules without persistence or changes to existing decisions. Record setting and rule changes without storing arbitrary preview text in audit history.
- Authenticated customers can report a published review once per account, with rate limiting. Categories are spam or advertising, offensive content, irrelevant content, suspected fraud and other. An explanation is optional. Admins resolve or dismiss reports with a recorded decision. Reports never change publication or reward state by themselves. Reporter identity is unavailable to public readers and review authors.
- Append moderation events for submission, resubmission, automatic approval or flagging, manual decisions, removal, report resolution, rule changes, and reward actions. Record actor ID, related IDs, states, reason, source, rule version and matched rule identifiers as applicable. Avoid copying private feedback, reporter details, rule preview input or credentials into the log. References survive deletion of source records.

### Engine checkpoint

- [ReviewModeration](../app/Services/Moderation/ReviewModeration.php) evaluates destination text and can record an advisory decision for a saved review. Decision events leave the publication state intact until the submission workflow applies them. A missing or invalid rule configuration or failed analysis produces a flag for manual review.
- The engine uses Unicode normalization, whole tokens, bounded obfuscation matching and local checks for promotional phrases, suspicious URLs and repetition. Duplicate detection checks up to 20 recent reviews from the same customer within 30 days and requires a separate promotion or external-link signal. The submission route allows five attempts per customer per minute.
- The admin JSON endpoints under `/admin/review-moderation/settings` read and update settings, preview draft rules, and list versioned changes. Updates require the current revision. History stores only the old and new values for changed rules, plus the mode, actor and revision. Preview never evaluates stored private system feedback or writes a decision.
- The submission workflow evaluates and records the decision inside the booking transaction. An automatic approval uses the same lifecycle as an administrator approval, with the rule version attached to the audit event. A flag leaves the review pending.

## Rewards, payments and notifications

- Issue one 3% account-bound, non-transferable, single-use and non-stackable voucher after the first eligible approval. Expiry is 30 days from issuance. No minimum subtotal or nominal discount cap applies. Separate eligible bookings can earn separate vouchers, including bookings made with a discount. Rating and criticism do not determine the reward.
- Serialize approval using the booking lock, then verify the review and lifetime issuance record within the transaction. Create the voucher and issuance record together. Database uniqueness applies to the booking and voucher in the issuance ledger. Consult existing voucher rows during rollout and reconcile any V1 issuance since the foundation migration. Expiry, revocation, unpublishing, removal and reapproval never erase a lifetime entitlement.
- Continue to pay the destination 90% of the original eligible subtotal. The platform funds the 3% reward out of its 10% commission and retains 7% before costs, subject to existing Rupiah rounding. Keep the server-calculated quote, booking amounts, Midtrans signatures and recorded payment timestamps.
- Ordinary unpublishing does not revoke a reward. For confirmed spam or fraud, an authorized admin records an explicit reason and can revoke only an unused, unreserved voucher. Coordinate with the checkout voucher row lock and the existing unresolved-payment reservation rules. A pending or ambiguous payment attempt blocks revocation. A verified late settlement must reconcile against the original booking and amount. Preserve redeemed vouchers and historical amounts.
- Reuse in-app notifications and toasts. Dispatch only after successful commit and deduplicate by event and recipient. Approval messaging can mention a voucher only after issuance succeeds. Localize moderation, resubmission, reward, revocation and report feedback. Keep generated codes out of customer interfaces.
- A prior V2 approval event prevents a later reapproval from creating a first voucher. The independent issuance ledger still protects bookings whose review or voucher changes, including early legacy rewards.

## Private feedback administration

Keep the separate System Feedback page under admin authorization. Add average, total, rating distribution, status distribution and time trends with date, rating, status and search filters. Keep pagination and detail views. CSV uses the active filters, neutralizes spreadsheet formulas and omits unnecessary personal data. Feedback never enters public review queries or reward calculations.

## Account management and security

The existing customer and admin account flows keep separate role checks. Sign-in is rate-limited by both IP and account/IP. Password changes rotate the remember token and refresh the initiating session. Other sessions bound to an earlier password fail the session middleware. Admins can deactivate accounts with booking or voucher history. The delete path preserves those records and administrator account mutations recheck the actor under a database lock. Administrative logout uses POST with CSRF protection.

Reports retain the reviewed rating and comment in the private report record, so moderators can examine the reported version after an edit. The reporter's identity and the report explanation stay out of public responses and audit events.

## Migration and legacy handling

The Phase 1 migration adds an unpublished marker, settings, reports, independent audit events and the lifetime issuance ledger. The ledger copies existing voucher identifiers, issue times and expiry times, marking them as legacy. No review, voucher or payment row is rewritten. WITA governs business dates and timestamps are stored in UTC.

A read-only local audit found one pending legacy review with an existing voucher and no private feedback. No approved legacy review lacked a voucher. Keep the early voucher and its expiry, and do not invent an approval event or feedback record. Existing pending reviews that were previously unpublished cannot be identified from the old state alone. One completed local booking has neither a verified Midtrans attempt nor a verified legacy payment record. It will require confirmed payment evidence for V2 eligibility. No data corrections are part of the foundation.
