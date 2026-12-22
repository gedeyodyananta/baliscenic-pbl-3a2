# Verification notes

The desktop figures were captured from the current local application using the guest, customer, and administrator views in Chromium at 1440 × 900 CSS pixels. A copied SQLite QA database provided synthetic records for authenticated pages. The e-ticket used a synthetic verified payment record in that copy. No real payment was made. The password reset capture opens the form with a preview token and does not exercise delivery or credential changes.

The batch matches PNG dimensions between the wireframe and prototype for each full page and crop. It opens each scene in Excalidraw, verifies its exported element count, checks grayscale shape colors and zero roughness, and checks the measured positions and sizes of branded and photographic placeholders. Segmentation uses measured gaps between content blocks and preserves matching source coordinates for both image sets. The per-group JSON files record the results and segment boundaries.

The editable scenes use Excalidraw’s Helvetica fallback. Font weights, tracking, and glyph widths may differ from the live website. Logos, brand wordmarks, and photos use editable X-marked placeholder groups. Functional SVGs and font icons are separate image objects. The figures document the rendered page states and represent the on-site payment interface without starting a payment or opening the external gateway.

The lecturer’s DOCX was unavailable in the workspace and attachments. The Indonesian caption sheets follow the requested academic fields for page name, figure caption, functional explanation, and interaction flow.

## Detail

```
PRODUCT        PASS · Route inventory and rendered local views used · evidence Strong
UX             PASS · Source screen order and control positions retained
CONTENT        PASS · Original visible copy captured with synthetic fixture data for private interfaces
UI             PASS · Desktop medium-fidelity scenes and matched prototype captures
DESIGN SYSTEM  PASS · Source geometry and visual hierarchy checked · native font fallback documented
ACCESSIBILITY  N/A · Static academic figures and editable scenes
RESPONSIVE     N/A · Single desktop viewport requested
EDGE CASES     PASS · Distinct booking, payment and e-ticket states covered with synthetic fixtures
CODE QUALITY   PASS · Generator exercised against the route manifest
VISUAL QA      PASS · Chromium desktop capture, representative render review, native-scene import and export checks
UNSLOP         PASS · Rendered application content used without added in-figure report text
FINAL          PASS
```
