# Dashboard operational activity

[Desktop dashboard at 1440 px](dashboard-1440.png) · [Mobile dashboard at 390 px](dashboard-390.png)

- **Recent bookings** shows the six latest records from the last seven calendar days in Bali, the total for that period, and a link to the same booking filter. The review preview uses the manual moderation queue and replaces the duplicate review count above it.
- **Pending reports and new messages** use the existing attention cards. Each card shows a count, a short preview, and links to the filtered queues. Empty queues use Indonesian messages.
- **Masukan Situs** now links to a staff-only Contact inbox. Staff can mark messages as read. The dashboard counts unread Contact messages and website feedback with status `new` separately and shows their combined count. This uses the existing status workflow for website feedback. The Contact form still requires successful email delivery before confirming submission. The new migration creates the inbox for future submissions.
- Financial calculations, revenue filters, charts, breakdowns, dashboard CSV export, and the sidebar retain their existing behavior.

## Verification

Separate Chromium customer and admin sessions created a booking, submitted a review and website feedback, sent a Contact message, and reported a public review. With the dashboard filtered to a different revenue month, the four operational counts changed from **8 / 0 / 1 / 0** to **9 / 1 / 2 / 2**. Approving the review, rejecting the report, resolving the feedback, and marking the message as read returned the counts to **9 / 0 / 1 / 0**. The filtered links showed the matching records.

Chromium checked 390 and 1440 px and found no dashboard overflow across all 11 configured viewport widths. **79 targeted Laravel tests passed**, covering the new dashboard and inbox behavior as well as financial totals and exports. Vite rebuilt and Graphify updated. The migration and workflow ran against an isolated local database.

## Detail

```text
PRODUCT        PASS · Counts correspond to the operating queues and are independent of the revenue period
UX             PASS · Preview, filter links, empty states, and explicit mark-as-read action
CONTENT        PASS · Indonesian labels and concise empty states
UI             PASS · Existing dashboard cards, tables, typography, and sidebar reused
DESIGN SYSTEM  PASS · Existing admin controls and tokens
ACCESSIBILITY  PASS · Named sections, labelled filter navigation, and native links and buttons
RESPONSIVE     PASS · Chromium verified 320 through 1920 CSS px
EDGE CASES     PASS · Empty previews, a different revenue month, and removal after moderation or reading
CODE QUALITY   PASS · 79 targeted tests, Vite build, and Graphify update
VISUAL QA      PASS · Authenticated dashboard captures at 390 and 1440 px reviewed against DESIGN.md
UNSLOP         PASS · Removed the duplicate review summary and kept the existing navigation
FINAL          PASS · Local verification
```
