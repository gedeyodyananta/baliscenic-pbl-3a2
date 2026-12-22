# Bali Scenic wireframe visual fidelity audit

| Set | Viewport | Native scenes | Matching section pairs |
| --- | --- | ---: | ---: |
| Desktop Public, Customer, Admin | 1440 × 900 | 44 | 26 |
| Mobile Public and Customer | 390 × 844 | 25 | 73 |

The saved website screenshots are the visual reference. Open [the comparison gallery](wireframe-visual-review.html) to review all 69 full-page pairs and 99 segmented pairs at one CSS pixel per captured layout pixel. On desktop pages, horizontal scrolling is synchronized between the website and wireframe panes. The [desktop index](wireframe-prototype/INDEX.md) and [mobile index](wireframe-prototype-mobile/INDEX.md) link to every regenerated scene and PNG.

## Corrections

| Area | Finding and correction | Affected templates and exports |
| --- | --- | --- |
| Typography | Headings and body text were off their website baselines. The generator now derives the source baseline from browser font metrics, preserves browser line breaks, and retains visible overflow ellipses. | Baseline correction applied throughout both output sets. Truncation verified on Information cards. |
| Input controls | Booking dates were blank, ticket quantities were left-aligned, password hints and authentication prefix icons were missing, and focus rings or resize grips were absent. Captures now include the date format and picker symbol, center the quantity, preserve safe placeholders, layer positioned icons above inputs, render visible focus and resize indicators, and use the source color for multiline placeholders. | Customer authentication, booking, contact, password and review forms, and admin forms. |
| Navigation, accordions and booking steps | The converter omitted some CSS-generated details. It now renders visible active underlines, FAQ marks, step connectors, and rounded step markers. | Public navigation, Information, Customer booking, payment, booking detail, and e-ticket. |
| Dashboard and badges | Legend swatches and destination status dots were missing. A refresh had also captured a different chart from the reference. Both series swatches are present, status badges retain their pill shapes and dots, and the editable chart image object uses the chart pixels from the saved reference. | Desktop dashboard and destination management. |
| Borders and surfaces | Opacity-bearing rounded borders became square, fieldset borders crossed their legends, and the e-ticket header ignored its parent’s rounded corners. The fixes preserve rounded borders, legend gaps, and the ticket’s top corners. | Payment, account controls, moderation settings and history, and e-ticket. |
| Images and timestamps | A light profile image placeholder made the white overlay hard to read, and X strokes escaped rounded corners. Dark profile placeholders now retain legibility and keep their marks within the corners. Relative notification times match the saved capture time. | Profile and notifications at both widths. |

The final section review also found a break through the mobile Write Review voucher callout. The generator now keeps the compact callout together. The break moved from 689 to 707 CSS px, and both PNG sets were re-cropped from their corresponding full-page files.

## Verification

- Compared the full-page raster pairs across 381 vertical bands, using image differences outside photo, logo, and chart placeholders to direct inspection. Reviewed readable crops on all 69 pages and from all 99 report segments, then rechecked the affected controls, chart, forms, badges, navigation, and footer after regeneration. The gallery also exposes every complete section at readable scale.
- Verified that each of the 99 segment pairs is a pixel-for-pixel crop of its corresponding full-page PNG. The PNG scale, segment positions, filenames, and paired website references are preserved.
- Reopened all 69 scenes in Excalidraw and checked native element integrity. Edited text through Excalidraw in desktop Home and mobile Booking as a smoke test. Those edits were discarded.
- For A4, preserve image proportions. The longest desktop segment is 1790 CSS px high and prints at approximately 17.4 cm when placed 14 cm wide. For mobile, use 9 cm for typical sections and about 8 cm for the tallest 876 px segment, which then prints at approximately 18.0 cm.
- The review covers the rendered states in the saved screenshots. The full image sets received automated raster coverage and readable sampled inspection. Every pixel and every control in every section did not receive individual manual sign-off.

## Remaining differences

Editable text uses Excalidraw’s Helvetica fallback. Serif shapes, font weights, glyph widths, and some native control details differ from the website. Some pictograms and the dashboard canvas are separately selectable images. Layered shadows and gradients are rendered schematically in grayscale. X-marked placeholders intentionally replace brand artwork and photos. No pixel-identical claim is made.

## Detail

```
PRODUCT        PASS · Uses the saved website references and isolated local fixture
UX             PASS · Corrected visible structure and controls in captured states
CONTENT        PASS · Source wording, layout breaks and visible truncation checked
UI             PASS · Grayscale and editable native objects retained
DESIGN SYSTEM  PASS · Shared paint order, borders, circles and typography baselines corrected
ACCESSIBILITY  N/A · Static wireframes and images
RESPONSIVE     PASS · Captured desktop and mobile widths verified
EDGE CASES     PASS · Native controls, rounded borders and screenshot-time values checked
CODE QUALITY   PASS · Shared generator exercised across both page sets
VISUAL QA      PASS · Raster comparisons and readable page and section checks completed as described
UNSLOP         PASS · No invented page content or extra in-figure labels
FINAL          PASS · Within the verification scope documented above
```



