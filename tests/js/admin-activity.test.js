import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

test('sidebar refreshes visible counts and retains them on request failure', async () => {
    const badges = ['reviews', 'reports', 'feedback'].map(key => ({
        dataset: { activityCount: key }, hidden: true, textContent: '',
    }));
    const listeners = {};
    const document = {
        hidden: false,
        querySelector: () => ({
            dataset: { adminActivity: '/admin/activity-counts' },
            querySelectorAll: () => badges,
        }),
        addEventListener: (name, listener) => { listeners[name] = listener; },
    };
    let ticks;
    let requests = 0;
    const responses = [
        { ok: true, json: async () => ({ reviews: 2, reports: 0, feedback: 4 }) },
        { ok: false },
        { ok: true, json: async () => ({ reviews: 0, reports: 1, feedback: 0 }) },
    ];
    runInNewContext(readFileSync(new URL('../../public/js/admin-activity.js', import.meta.url), 'utf8'), {
        AbortSignal,
        document,
        fetch: async (url, options) => {
            requests++;
            assert.equal(url, '/admin/activity-counts');
            assert.equal(options.credentials, 'same-origin');
            return responses.shift();
        },
        window: {
            setInterval(callback, delay) {
                assert.equal(delay, 30000);
                ticks = callback;
            },
            addEventListener: () => {},
        },
    });
    await new Promise(resolve => setImmediate(resolve));
    assert.deepEqual(badges.map(badge => badge.textContent), ['2', '', '4']);

    document.hidden = true;
    await ticks();
    assert.equal(requests, 1);

    document.hidden = false;
    await listeners.visibilitychange();
    assert.deepEqual(badges.map(badge => badge.textContent), ['2', '', '4']);

    await ticks();
    assert.deepEqual(badges.map(badge => badge.textContent), ['', '1', '']);
    assert.deepEqual(badges.map(badge => badge.hidden), [true, false, true]);
});
