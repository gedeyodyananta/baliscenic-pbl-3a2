import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const site = readFileSync(new URL('../../public/js/site.js', import.meta.url), 'utf8');
const navigationCss = readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8');
const destinationCss = readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8');
const destinationFilters = readFileSync(new URL('../../public/js/destination-filters.js', import.meta.url), 'utf8');
const destinationView = readFileSync(new URL('../../resources/views/destinations/index.blade.php', import.meta.url), 'utf8');

test('floating dot auto-hide is thresholded, mobile-only, and respects menu and focus', () => {
    assert.match(site, /FLOATING_DOT_SCROLL_THRESHOLD\s*=\s*24/);
    assert.match(site, /FLOATING_DOT_TOP_THRESHOLD\s*=\s*80/);
    assert.match(site, /if \(delta < 0\) \{\s*showFloatingDot\(\)/);
    assert.match(site, /homeNavTrigger\.classList\.add\(['"]is-scroll-hidden['"]/);
    assert.doesNotMatch(site + navigationCss, /is-collision-hidden/);
    assert.match(site, /prefers-reduced-motion:\s*reduce/);
    assert.match(site, /document\.activeElement\s*===\s*homeNavTrigger\s*&&\s*homeNavTrigger\.matches\(':focus-visible'\)/);
    assert.match(site, /aria-expanded['"]\)\s*===\s*['"]true/);
});

test('hidden dot uses reversible 250ms opacity/translate motion and cannot receive pointer input', () => {
    assert.match(navigationCss, /\.home-navigation-trigger\.is-scroll-hidden\s*\{[^}]*opacity:\s*0[^}]*transform:\s*translateY\(-8px\)[^}]*pointer-events:\s*none/s);
    assert.match(navigationCss, /transition:\s*opacity 250ms[^;]*transform 250ms/);
    assert.match(navigationCss, /\.home-navigation-trigger\[aria-expanded="true"\],\s*\.home-navigation-trigger:focus-visible\s*\{[^}]*opacity:\s*1/);
    assert.doesNotMatch(navigationCss, /\.home-navigation-trigger:focus(?=\s*[,\{])/);
    assert.match(navigationCss, /@media\s*\(prefers-reduced-motion:\s*reduce\)[\s\S]*?\.home-navigation-trigger\.is-scroll-hidden[^{]*\{[^}]*transform:\s*none/s);
});

test('mobile sort selector keeps a 44px hit area with its compact visual control', () => {
    assert.match(destinationCss, /\.dest-explore-sort__select\s*\{[^}]*min-height:\s*44px/s);
    assert.match(destinationCss, /\.dest-explore-sort::before\s*\{[^}]*inset-block:\s*7px[^}]*pointer-events:\s*none/s);
});

test('mobile reset lives with filters so the sort/count row keeps its position', () => {
    const filterNavigation = destinationView.match(/<nav class="dest-explore-filters"[\s\S]*?<\/nav>/)?.[0] ?? '';
    assert.match(filterNavigation, /dest-explore-reset--mobile/);
    assert.match(destinationFilters, /filters\?\.querySelector\('\.dest-explore-reset--mobile'\)\?\.remove\(\)/);
    assert.match(destinationFilters, /if \(mobileReset\) filters\?\.append\(mobileReset\)/);
    assert.match(destinationCss, /\.dest-explore-controls__meta\s*\{[^}]*grid-template-columns:\s*minmax\(0,\s*1fr\)\s+8em/s);
    assert.match(destinationCss, /\.dest-explore-count\s*\{[^}]*width:\s*8em[^}]*white-space:\s*nowrap/s);
});

test('the destination category underline follows aria-current instead of persistently styled links', () => {
    const css = readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8');
    assert.match(css, /\[data-destination-filter\]\[aria-current="page"\]\s*\{\s*border-bottom-color:\s*var\(--dest-forest\)/);
    const filterClasses = destinationView.match(/\$filterBaseCls = '[^']*'/)?.[0] ?? '';
    assert.match(filterClasses, /border-transparent/);
    assert.doesNotMatch(filterClasses, /hover:border-|!border-/);
    assert.doesNotMatch(destinationView, /\$filterActiveCls/);
});
