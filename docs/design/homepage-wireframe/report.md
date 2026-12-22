# Bali Scenic homepage wireframe

Playwright measured the latest local English homepage in a fresh guest session at a 1440 × 900 CSS-pixel viewport. The full page measures 1440 × 7813 CSS pixels. The capture shows the closed navigation and the visible Kelingking Beach hero slide. The side-by-side image shows the website on the left and the Excalidraw export on the right.

| Section | Top (CSS px) | Height (CSS px) |
| --- | ---: | ---: |
| Navigation and hero | 0 | 900 |
| Featured destinations | 900 | 2003.53125 |
| Discover more | 2903.53125 | 1497.703125 |
| Booking steps | 4401.234375 | 525.6875 |
| About Bali Scenic | 4926.921875 | 1236.828125 |
| Visitor reviews | 6163.75 | 645.1875 |
| Closing call to action | 6808.9375 | 560 |
| Footer | 7368.9375 | 444 |

The measurement file records the rendered boxes, text runs, CSS spacing, typography, control borders and radii, and image sizes and cropping settings. The scene preserves all 155 visible text lines and the exact bounding boxes of all nine photographs. All nine photos are represented by editable shapes. Text, shapes and buttons can be selected individually within their groups. Logos, stars and the decorative divider are separate image objects. The page background is locked to make selection easier and can be unlocked.

The Excalidraw file opened and reopened with 267 elements. The 2× export measures 2880 × 15626 pixels and passed a pixel-level grayscale check. Visual comparison covered each section. Geometry checks found no missing text, shifted photo placeholders, off-page text or overlapping text blocks.

## Reproduction limits

Excalidraw uses editable Helvetica text for this scene. The source uses Playfair Display and Plus Jakarta Sans. The measurement file retains the original font sizes, weights, line heights, tracking and alignment. The scene preserves the observed line breaks and font sizes. Helvetica glyph widths and font weights differ from the source, so some lines occupy a slightly different width. Solid grayscale shapes with higher-contrast X marks replace photographs and their overlays. Eight section PNGs are cropped from the 2× export at the measured section boundaries. Formal Indonesian captions and functional descriptions are in captions-id.md. The scene captures one static homepage state.

## Detail

```
PRODUCT        PASS · Current local homepage rendered in Chromium · evidence Strong · RYUX Analyze, QA and Unslop applied
UX             PASS · Section order, controls and hierarchy preserved · no pricing plan comparison
CONTENT        PASS · All 155 visible text lines checked against the rendered DOM
UI             PASS · Medium-fidelity grayscale at one viewport · seven homepage sections plus footer · nine photo stand-ins requested
DESIGN SYSTEM  PASS · Source geometry, control styles and branding retained · grayscale and portable font substitutions documented
ACCESSIBILITY  N/A · Static document and preview
RESPONSIVE     N/A · One desktop viewport requested
EDGE CASES     N/A · Static guest default state. Open menu, alternate slides and other viewports are outside this capture.
CODE QUALITY   N/A · No application code changes
VISUAL QA      PASS · Playwright Chromium at 1440 × 900, Excalidraw reopen, full-page comparison and geometry checks
UNSLOP         PASS · Original copy and public data, measured geometry and no added UI copy
FINAL          PASS
```


