export const WELCOME_INTRO_FADE_DURATION_MS = 400;

export function shouldPlayWelcomeIntro({ scrollY, navigationType, reducedMotion, persisted = false }) {
    return scrollY === 0
        && navigationType === 'navigate'
        && !reducedMotion
        && !persisted;
}

export function getWelcomeIntroOpacity({
    currentFrame,
    totalFrames,
    durationSeconds,
    fadeDurationMs = WELCOME_INTRO_FADE_DURATION_MS,
}) {
    if (
        !Number.isFinite(currentFrame)
        || !Number.isFinite(totalFrames)
        || !Number.isFinite(durationSeconds)
        || !Number.isFinite(fadeDurationMs)
        || totalFrames <= 0
        || durationSeconds <= 0
        || fadeDurationMs <= 0
    ) {
        return null;
    }

    const fadeFrames = Math.min(totalFrames, (fadeDurationMs / (durationSeconds * 1000)) * totalFrames);

    if (!Number.isFinite(fadeFrames) || fadeFrames <= 0) return null;

    const frame = Math.max(0, Math.min(totalFrames, currentFrame));
    const fadeStartFrame = totalFrames - fadeFrames;

    if (frame <= fadeStartFrame) return 1;

    const remaining = (totalFrames - frame) / fadeFrames;
    return remaining * remaining * (3 - 2 * remaining);
}
