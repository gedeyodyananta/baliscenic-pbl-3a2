import {
    getWelcomeIntroOpacity,
    shouldPlayWelcomeIntro,
    WELCOME_INTRO_FADE_DURATION_MS,
} from './welcome-intro-policy.js';

const root = document.documentElement;
const intro = document.querySelector('[data-welcome-intro]');
const canvas = intro?.querySelector('[data-welcome-intro-canvas]');

if (intro && canvas) {
    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    let player = null;
    let dismissed = false;
    let pageShowHandled = false;
    let pageWasHidden = false;
    let closingTimer = null;
    let closingAnimationFrame = null;

    function cleanupIntro(preserveOpacity = false) {
        window.clearTimeout(closingTimer);
        closingTimer = null;

        if (closingAnimationFrame !== null) {
            window.cancelAnimationFrame(closingAnimationFrame);
            closingAnimationFrame = null;
        }

        window.removeEventListener('scroll', handleScroll);
        window.removeEventListener('pagehide', handlePageHide);
        window.removeEventListener('pageshow', handlePageShow);
        motionPreference.removeEventListener('change', handleMotionPreferenceChange);
        player?.destroy();
        player = null;
        canvas.hidden = true;
        intro.hidden = true;
        intro.style.removeProperty('transition');
        if (!preserveOpacity) intro.style.removeProperty('opacity');
        root.classList.remove('welcome-intro-active', 'welcome-intro-playing', 'welcome-intro-closing');
    }

    function dismissIntro(immediate = false) {
        if (dismissed) {
            if (immediate) cleanupIntro();
            return;
        }

        dismissed = true;
        window.removeEventListener('scroll', handleScroll);

        if (immediate || motionPreference.matches) {
            cleanupIntro();
            return;
        }

        intro.style.opacity = window.getComputedStyle(intro).opacity;
        intro.style.transition = `opacity ${WELCOME_INTRO_FADE_DURATION_MS}ms var(--ease-standard)`;
        root.classList.remove('welcome-intro-active');
        root.classList.add('welcome-intro-closing');
        closingAnimationFrame = window.requestAnimationFrame(() => {
            closingAnimationFrame = null;

            if (intro.hidden) return;

            intro.style.opacity = '0';
            closingTimer = window.setTimeout(cleanupIntro, WELCOME_INTRO_FADE_DURATION_MS);
        });
    }

    function handleScroll() {
        if (window.scrollY > 0) dismissIntro();
    }

    function handlePageHide() {
        pageWasHidden = true;
        dismissIntro(true);
    }

    function handleMotionPreferenceChange(event) {
        if (event.matches) dismissIntro(true);
    }

    function handleFirstFrame() {
        if (dismissed) return;

        root.classList.add('welcome-intro-playing');
        player?.removeEventListener('render', handleFirstFrame);
    }

    function handleAnimationFrame(event) {
        if (dismissed || !player) return;

        const opacity = getWelcomeIntroOpacity({
            currentFrame: event.currentFrame,
            totalFrames: player.totalFrames,
            durationSeconds: player.duration,
        });

        if (opacity === null) {
            console.error('Unable to synchronize the Welcome intro fade with the Lottie timeline.');
            dismissIntro(true);
            return;
        }

        if (opacity === 1) {
            intro.style.removeProperty('opacity');
            return;
        }

        intro.style.opacity = String(opacity);
    }

    function handleAnimationComplete() {
        if (dismissed) return;

        dismissed = true;
        intro.style.opacity = '0';
        cleanupIntro(true);
    }

    function handleAnimationError(event) {
        console.error('The Welcome Lottie could not load or render.', event);
        dismissIntro(true);
    }

    async function startIntro(persisted) {
        if (pageWasHidden) {
            cleanupIntro();
            return;
        }

        const navigationType = window.performance.getEntriesByType('navigation')[0]?.type ?? 'navigate';
        const eligible = shouldPlayWelcomeIntro({
            scrollY: window.scrollY,
            navigationType,
            reducedMotion: motionPreference.matches,
            persisted,
        });

        if (!eligible) {
            cleanupIntro();
            return;
        }

        intro.hidden = false;
        canvas.hidden = false;
        root.classList.add('welcome-intro-active');
        window.addEventListener('scroll', handleScroll, { passive: true });
        motionPreference.addEventListener('change', handleMotionPreferenceChange);

        try {
            const [{ DotLottie }, { default: wasmUrl }] = await Promise.all([
                import('@lottiefiles/dotlottie-web'),
                import('@lottiefiles/dotlottie-web/dotlottie-player.wasm?url'),
            ]);

            if (dismissed || motionPreference.matches) {
                dismissIntro(true);
                return;
            }

            DotLottie.setWasmUrl(wasmUrl);
            player = new DotLottie({
                canvas,
                src: canvas.dataset.src,
                autoplay: true,
                loop: false,
                layout: { fit: 'contain', align: [0.5, 0.5] },
                renderConfig: { autoResize: true },
            });
            player.addEventListener('render', handleFirstFrame);
            player.addEventListener('frame', handleAnimationFrame);
            player.addEventListener('complete', handleAnimationComplete);
            player.addEventListener('loadError', handleAnimationError);
            player.addEventListener('renderError', handleAnimationError);
        } catch (error) {
            console.error('Unable to initialize the Welcome intro.', error);
            dismissIntro(true);
        }
    }

    function handlePageShow(event) {
        if (pageShowHandled) return;

        pageShowHandled = true;
        window.removeEventListener('pageshow', handlePageShow);
        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => startIntro(Boolean(event.persisted)));
        });
    }

    window.addEventListener('pagehide', handlePageHide);
    window.addEventListener('pageshow', handlePageShow, { once: true });

    if (document.readyState === 'complete') {
        handlePageShow({ persisted: false });
    }
}
