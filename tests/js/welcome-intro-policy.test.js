import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const read = (path) => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
const home = read('resources/views/home.blade.php');
const css = read('resources/css/app.css');
const layout = read('resources/views/layouts/app.blade.php');

test('sets up the SVG overlay before first paint and caps its lifetime', () => {
    const bootstrap = home.slice(home.indexOf("@push('head_early')"), home.indexOf('@endpush'));
    assert.ok(layout.indexOf("@stack('head_early')") < layout.indexOf("@vite(['resources/css/app.css'])"));
    assert.match(bootstrap, /document.cookie.split\('; '\).includes\(cookie\)/);
    assert.match(bootstrap, /navigation\?\.type/);
    assert.match(bootstrap, /scrollY !== 0/);
    assert.match(bootstrap, /prefers-reduced-motion/);
    assert.match(bootstrap, /const budget = 1950/);
    assert.match(bootstrap, /setTimeout\(finish, budget\)/);
    assert.match(bootstrap, /window.addEventListener\('animationend', handleAnimationEnd\)/);
    assert.doesNotMatch(home, /dotlottie|\.lottie|data-welcome-intro-canvas/);
});

test('the ink reveal retains all paths from the original ivory logo', () => {
    const paths = (markup) => [...markup.matchAll(/<path d="([^"]+)"/g)].map(match => match[1]);
    const original = paths(read('public/assets/branding/baliscenic-dark.svg'));
    const overlay = read('resources/views/components/welcome-ink-logo.blade.php');
    assert.equal(original.length, 7);
    assert.deepEqual(paths(overlay), original);
    assert.equal([...overlay.matchAll(/pathLength="1"/g)].length, 6);
});

test('the logo and backdrop start fading together within the two-second budget', () => {
    assert.match(css, /--welcome-duration: 1800ms/);
    assert.match(css, /animation: welcome-logo-fade var\(--welcome-duration\) both/);
    assert.match(css, /animation: welcome-blur-clear var\(--welcome-duration\) both/);
    assert.match(css, /0%, 73% \{ backdrop-filter: blur\(9px\); \}/);
    assert.match(css, /0%, 73% \{ opacity: 1; \}/);
});
