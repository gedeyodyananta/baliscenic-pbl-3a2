# About hero gallery

[1440 px](gallery-1440.png) · [1920 px](gallery-1920.png)

The desktop gallery uses equal 4:5 side photographs and a larger 4:3 center photograph. A shared caption row aligns every image bottom edge and caption while keeping the column gaps equal. The desktop crop of Kelingking Beach shifts left to bring the headland into view. All three photographs come from the existing assets.

Chromium measured equal column gaps of 36 px at 1440 px and 40 px at 1920 px. Image bottom edges and caption tops matched at both widths, with caption alignment also verified in Indonesian. The rendered mobile gallery matched the baseline geometry below the existing 768 px breakpoint. No horizontal page overflow appeared across the 12 widths checked.

Two targeted Laravel tests passed. Vite rebuilt and Graphify updated. The RYUX scan reported zero failures and eight page-level advisories.

## Detail

```text
PRODUCT        N/A · Gallery alignment only
UX             PASS · Existing gallery order and navigation
CONTENT        PASS · Original captions and photo assets
UI             PASS · Matching 4:5 portraits, larger 4:3 center, shared caption row
DESIGN SYSTEM  PASS · Existing About grid and spacing
ACCESSIBILITY  PASS · Original alternative text and figure captions, zero RYUX failures
RESPONSIVE     PASS · Desktop measurements and mobile geometry checks
EDGE CASES     PASS · English and Indonesian caption alignment
CODE QUALITY   PASS · Targeted tests, Vite, and Graphify
VISUAL QA      PASS · Captures at 1440 and 1920 px
UNSLOP         PASS · Original destination photography carries the gallery
FINAL          PASS
```
