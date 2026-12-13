import wasmUrl from '@lottiefiles/dotlottie-web/dotlottie-player.wasm?url';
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
    const loading = new AbortController();
    let player = null;
    let dismissed = false;
    let closing = null;

    function cleanupIntro() {
        loading.abort();
        window.removeEventListener('scroll', handleScroll);
        window.removeEventListener('pagehide', handlePageHide);
        motionPreference.removeEventListener('change', handleMotionPreferenceChange);
        intro.hidden = true;
        canvas.hidden = true;
        closing?.cancel();
        player?.destroy();
        player = null;
        root.classList.remove('welcome-intro-pending', 'welcome-intro-active', 'welcome-intro-playing');
    }

    function dismissIntro(immediate = false) {
        if (dismissed && !immediate) return;
        dismissed = true;
        loading.abort();
        if (immediate || motionPreference.matches || intro.hidden) {
            cleanupIntro();
            return;
        }

        closing = intro.animate([
            { opacity: getComputedStyle(intro).opacity },
            { opacity: 0 },
        ], { duration: WELCOME_INTRO_FADE_DURATION_MS, easing: 'ease-out', fill: 'forwards' });
        closing.finished.then(cleanupIntro, () => {});
    }

    function handleScroll() {
        if (window.scrollY > 0) dismissIntro();
    }

    function handlePageHide() {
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
            dismissIntro(true);
        } else if (opacity !== 1) {
            intro.style.opacity = String(opacity);
        }
    }

    function handleAnimationComplete() {
        if (dismissed) return;
        intro.style.opacity = '0';
        dismissIntro(true);
    }

    function handleAnimationError(event) {
        console.error('The Welcome Lottie could not load or render.', event);
        dismissIntro(true);
    }

    async function startIntro() {
        const navigationType = performance.getEntriesByType('navigation')[0]?.type ?? 'navigate';
        if (!shouldPlayWelcomeIntro({ scrollY: window.scrollY, navigationType, reducedMotion: motionPreference.matches })) {
            dismissIntro(true);
            return;
        }

        root.classList.replace('welcome-intro-pending', 'welcome-intro-active');
        window.addEventListener('scroll', handleScroll, { passive: true });
        window.addEventListener('pagehide', handlePageHide);
        motionPreference.addEventListener('change', handleMotionPreferenceChange);

        try {
            const [DotLottie, data] = await Promise.all([
                import('@lottiefiles/dotlottie-web').then(async ({ DotLottie }) => {
                    DotLottie.setWasmUrl(wasmUrl);
                    await DotLottie.preload();
                    return DotLottie;
                }),
                fetch(canvas.dataset.src, { signal: loading.signal }).then((response) => {
                    if (!response.ok) throw new Error(`Welcome asset returned HTTP ${response.status}`);
                    return response.arrayBuffer();
                }),
            ]);

            if (dismissed) return;
            const renderConfig = { autoResize: true };
            if (window.matchMedia('(max-width: 640px)').matches && window.devicePixelRatio > 2) {
                renderConfig.devicePixelRatio = 2;
            }

            player = new DotLottie({
                canvas,
                data,
                autoplay: true,
                loop: false,
                renderConfig,
                layout: { fit: 'contain', align: [0.5, 0.5] },
            });
            player.addEventListener('render', handleFirstFrame);
            player.addEventListener('frame', handleAnimationFrame);
            player.addEventListener('complete', handleAnimationComplete);
            player.addEventListener('loadError', handleAnimationError);
            player.addEventListener('renderError', handleAnimationError);
        } catch (error) {
            if (!dismissed) handleAnimationError(error);
        }
    }

    startIntro();
}
