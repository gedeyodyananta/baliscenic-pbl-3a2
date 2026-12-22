# Bali Scenic editorial and authentication refinement

[390 px before and after](comparison-390.jpg) · [1440 px before and after](comparison-1440.jpg) · [Viewport results](viewport-results.json)

## Implementation

- Article Detail retains the masthead, category underline, publication date, and Back destination. Its cover uses a 16:10 crop and the beginner guide’s fallback uses an existing landscape photograph of Jatiluwih. The article body pairs Playfair Display section headings with Plus Jakarta Sans copy on desktop and stacks them on mobile. Editor-authored heading levels drive the layout, including a fallback for older articles that use third- or fourth-level headings. Inline photographs keep their proportions and captions. [AYANA editorial reference](https://www.ayana.com/bali/offers/guidepost-ayana/)
- Privacy Policy and Travel & Booking Terms use the same section component, Soft Ivory canvas, left-aligned titles, and Profile’s compact footer. This change preserves the existing English and Indonesian legal wording and draft disclosures.
- All five authentication screens use shared Deep Forest, Soft Ivory, and Forest Green tokens. The public forms and Indonesian admin form retain their logos, controls, validation, and return paths. The desktop Back link uses a Soft Ivory focus ring against Deep Forest.
- The bundled waterfall guide now covers the five places named in the checkpoint’s Indonesian copy. A guarded migration updates original stock copy per language and preserves editor-authored revisions. [Sekumpul village](https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=340111&slug=desa-wisata-sekumpul) · [Sekumpul access](https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&slug=air-terjun-sekumpul) · [Banyumala](https://disbudpar.bulelengkab.go.id/informasi/detail/artikel/65_megahnya-air-terjun-kembar-banyumala-sepotong-surga-di-bali-utara) · [Pucak Manik](https://disbudpar.bulelengkab.go.id/informasi/detail/infografis/26_air-terjun-pucak-manik) · [Melanting](https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&slug=air-terjun-melanting) · [Nungnung](https://sita.badungkab.go.id/en/destinations/the-beauty-of-nungnung-waterfall-in-north-badung-bali)

## Verification

- Playwright Chromium rendered all eight public and admin screens at widths from 320 to 1920 CSS px, with English and Indonesian captures at 390 and 1440 px. The 117-capture matrix found no horizontal overflow, image proportion failures, or browser console errors.
- Browser interaction checks covered guest and customer navigation, the article Back destination, password toggles, credential errors, successful customer and admin sign-in, the admin Remember Me checkbox, and the article editor hint. Neighboring checks covered Profile, Information, Contact, and the public 404.
- 99 targeted Laravel tests and four targeted JavaScript tests passed. The final authentication template and article content changes also passed focused reruns. Vite rebuilt and Graphify updated. Vite reported six existing absolute image references that resolve at runtime. All six files are present.
- RYUX reported zero failures at 320, 390, 1280, and 1440 px. It flagged shared footer link sizes and contrast as advisories that pass its WCAG checks, plus adjacent type sizes on Article Detail at 1280 px. The existing shared footer and its typography were preserved.

### Additional screenshots

| State | 390 px | 1440 px |
| --- | --- | --- |
| Indonesian article | [Masthead](after-article-id-390.png) · [Body](after-article-body-id-390.png) | [Masthead](after-article-id-1440.png) · [Body](after-article-body-id-1440.png) |
| Indonesian legal pages | [Privacy](after-privacy-id-390.png) · [Terms](after-terms-id-390.png) | [Privacy](after-privacy-id-1440.png) · [Terms](after-terms-id-1440.png) |
| Indonesian customer auth | [Sign In](after-sign-in-id-390.png) · [Register](after-register-id-390.png) · [Forgot](after-forgot-id-390.png) · [Reset](after-reset-id-390.png) | [Sign In](after-sign-in-id-1440.png) · [Register](after-register-id-1440.png) · [Forgot](after-forgot-id-1440.png) · [Reset](after-reset-id-1440.png) |
| Signed-in article navigation | [Mobile](after-article-account-menu-390.png) | [Desktop](after-article-account-menu-1440.png) |
| Credential errors | [Customer](after-sign-in-error-390.png) · [Admin](after-admin-login-error-390.png) | [Customer](after-sign-in-error-1440.png) · [Admin](after-admin-login-error-1440.png) |
| Article editor | [Mobile](after-article-editor-390.png) | [Desktop](after-article-editor-1440.png) |

## Detail

```text
PRODUCT        PASS · Reader, account, and editor flows follow DESIGN.md · evidence Strong · rationale 4 lines, annotations none · modules read Build, Visual QA, and Unslop
UX             PASS · Preserved Back destinations, account controls, and form actions · no pricing
CONTENT        PASS · Existing legal disclosures preserved and waterfall sections sourced to tourism offices · open rules on screen none
UI             PASS · Natural Editorial and task UI · signature landscape cover, paired reading columns, and solid Deep Forest · approved direction supplied · made assets 0/0 · existing publication photographs and logo reused
DESIGN SYSTEM  PASS · Shared color and type tokens and a common editorial section · existing icons and brand component reused
ACCESSIBILITY  PASS · RYUX zero failures, contrasting auth focus, named password controls, and existing footer advisories recorded
RESPONSIVE     PASS · All 11 widths rendered · one column on phones and paired sections on desktop
EDGE CASES     PASS · Guest and signed-in article, credential errors and successful login, legacy and headingless CMS content, bilingual legal and auth
CODE QUALITY   PASS · Targeted Laravel and JavaScript checks, production Vite build, and Graphify update
VISUAL QA      PASS · Chromium before and after at 390 and 1440 px and RYUX at 320, 390, 1280, and 1440 px
UNSLOP         PASS · Kept destination photography in the article and removed photo backgrounds, redundant labels, and the article outline
FINAL          PASS
```
