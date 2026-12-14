import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    getWelcomeIntroOpacity,
    shouldPlayWelcomeIntro,
    WELCOME_INTRO_FADE_DURATION_MS,
} from '../../resources/js/welcome-intro-policy.js';

const freshTopVisit = {
    scrollY: 0,
    navigationType: 'navigate',
    reducedMotion: false,
};

test('marks eligible first paints before the homepage stylesheet', () => {
    const template = readFileSync(new URL('../../resources/views/home.blade.php', import.meta.url), 'utf8');
    const styles = template.slice(template.indexOf("@section('styles')"), template.indexOf('@endsection'));
    const introCss = readFileSync(new URL('../../public/css/home.css', import.meta.url), 'utf8');
    const bootstrapIndex = styles.indexOf('welcome-intro-pending');
    const stylesheetIndex = styles.indexOf('<x-stylesheet file="home.css"');

    assert.ok(bootstrapIndex !== -1 && bootstrapIndex < stylesheetIndex);
    assert.match(styles, /navigation\?\.type/);
    assert.match(styles, /'navigate'/);
    assert.match(styles, /scrollY\s*===\s*0/);
    assert.match(styles, /prefers-reduced-motion/);
    assert.match(styles, /addEventListener\('load'/);
    assert.match(template, /class="welcome-intro__logo"/);
    assert.match(introCss, /\.welcome-intro__logo\s*\{[^}]*display:\s*block/s);
    assert.match(introCss, /html\.welcome-intro-playing \.welcome-intro__logo \{ visibility: hidden; \}/);
});

test('plays on a fresh homepage navigation at scroll position zero', () => {
    assert.equal(shouldPlayWelcomeIntro(freshTopVisit), true);
});

test('skips when browser history restores a middle or bottom position', () => {
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, scrollY: 640 }), false);
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, scrollY: 2400 }), false);
});

test('skips browser back and forward traversals even at the top', () => {
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, navigationType: 'back_forward' }), false);
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, persisted: true }), false);
});

test('allows a new homepage navigation after an earlier entry in this tab', () => {
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, hasPlayed: true }), true);
});

test('skips under reduced motion and on reloads', () => {
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, reducedMotion: true }), false);
    assert.equal(shouldPlayWelcomeIntro({ ...freshTopVisit, navigationType: 'reload' }), false);
});

test('holds the intro at full opacity until the final fade window', () => {
    const opacity = (currentFrame) => getWelcomeIntroOpacity({
        currentFrame,
        totalFrames: 204,
        durationSeconds: 3.4,
        fadeDurationMs: WELCOME_INTRO_FADE_DURATION_MS,
    });

    assert.equal(WELCOME_INTRO_FADE_DURATION_MS, 400);
    assert.equal(opacity(179), 1);
    assert.equal(opacity(180), 1);
    assert.ok(Math.abs(opacity(186) - 0.84375) < 1e-10);
    assert.ok(Math.abs(opacity(192) - 0.5) < 1e-10);
    assert.ok(Math.abs(opacity(198) - 0.15625) < 1e-10);
});

test('the welcome uses the authored timeline without a startup or playback timer', () => {
    const script = readFileSync(new URL('../../resources/js/welcome-intro.js', import.meta.url), 'utf8');
    const template = readFileSync(new URL('../../resources/views/home.blade.php', import.meta.url), 'utf8');
    const bootstrap = template.slice(template.indexOf("@section('styles')"), template.indexOf('@endsection'));

    assert.match(script, /durationSeconds: player\.duration/);
    assert.doesNotMatch(script, /setSpeed|setSegment|setFrame|setTimeout|playbackMs/);
    assert.doesNotMatch(bootstrap, /setTimeout/);
});

test('reaches zero opacity on the animation end frame', () => {
    assert.equal(getWelcomeIntroOpacity({
        currentFrame: 204,
        totalFrames: 204,
        durationSeconds: 3.4,
        fadeDurationMs: WELCOME_INTRO_FADE_DURATION_MS,
    }), 0);
});

test('rejects unusable timing metadata instead of inventing a fade', () => {
    assert.equal(getWelcomeIntroOpacity({
        currentFrame: 0,
        totalFrames: 0,
        durationSeconds: 0,
        fadeDurationMs: WELCOME_INTRO_FADE_DURATION_MS,
    }), null);
});
