# Admin dashboard, sidebar, and destination management

[Desktop dashboard](dashboard-1440.png) · [Mobile dashboard](dashboard-390.png) · [Mobile sidebar](sidebar-390.png) · [Desktop destinations](destinations-1440.png) · [Mobile destinations](destinations-390.png)

- The monthly summary leads the dashboard. The four KPIs, daily chart, gross-sales top five, recent bookings, and moderation preview retain their existing roles. The former attention section was removed.
- The authenticated sidebar endpoint shares the review, report, and message queue definitions. The badges refresh every 30 seconds while the page is visible, on return to a tab, and when an admin action loads its result page. Zero counts are hidden and request failures retain the last successful counts.
- The sales breakdown opens on demand. It includes zero-sales destinations in the selected destination scope and uses verified bookings in the selected month and status for all amounts and ticket counts. The footer and CSV share the totals. The CSV appends a ticket column and includes a destination total row. Screenshots show the breakdown opened for inspection.
- Destination actions reuse the shared admin buttons. Publication and availability have separate labels and controls. New destinations take the next display order, and editing preserves the original order.

## Verification

Separate Chromium customer and admin sessions submitted a review, a review report, a Contact inquiry, and site feedback. The sidebar started at **1 / 1 / 0** for reviews, reports, and messages, then polled the endpoint and updated to **2 / 2 / 2**. Approving the review, rejecting the report, marking the inquiry read, and resolving the site feedback restored **1 / 1 / 0**. A customer request to the endpoint returned HTTP 403.

The expanded dashboard passed overflow checks at 11 widths from 320 through 1920 px. At 390 and 1440 px, destination actions were checked for equal heights, horizontal alignment, and clipping. Bookings, reviews, articles, customers, site feedback, and review reports were checked at those two widths for overflow and table action clipping. Chromium also verified the destination create and edit views, public visibility for a temporarily closed published destination, and the existing booking redirect. Dashboard row values and totals matched the CSV across three filter combinations.

**116 targeted Laravel tests and 7 targeted JavaScript tests passed.** Vite rebuilt and Graphify updated. The Contact inbox migration is recorded on local MySQL. Two unrelated article-content migrations remain pending. This refinement adds no migration. Browser writes used an isolated local fixture database.

## Detail

```text
PRODUCT        PASS · Financial metrics and administrative queue indicators have distinct locations
UX             PASS · Collapsed sales detail, existing navigation, and shared table actions
CONTENT        PASS · Publication and availability use distinct Indonesian labels
UI             PASS · Existing admin palette, spacing, and layout
DESIGN SYSTEM  PASS · Shared button styles and sidebar badge tokens
ACCESSIBILITY  PASS · Visible actions, native filters, and responsive table headers verified
RESPONSIVE     PASS · 11 dashboard and destination widths and six neighboring page checks
EDGE CASES     PASS · Zero badges, request failure, zero sales, and temporarily closed published destinations
CODE QUALITY   PASS · Targeted Laravel and JavaScript checks, Vite, and Graphify
VISUAL QA      PASS · Authenticated Chromium desktop and mobile rendering
UNSLOP         PASS · Removed duplicate operational summaries and unused attention styling
FINAL          PASS · Local verification
```
