const moderationForm = document.getElementById('review-settings-form');
const previewForm    = document.getElementById('review-preview-form');

// ── Keyword show/hide toggles ──────────────────────────────────────────────
document.querySelectorAll('.mod-keywords-toggle').forEach((btn) => {
    const rule     = btn.dataset.toggleRule;
    const panel    = document.getElementById('keywords-' + rule);
    const label    = btn.querySelector('.mod-kw-label');
    const iconShow = btn.querySelector('.mod-kw-icon-show');
    const iconHide = btn.querySelector('.mod-kw-icon-hide');

    btn.addEventListener('click', () => {
        const isOpen = btn.getAttribute('aria-expanded') === 'true';

        if (isOpen) {
            panel.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            if (label)    label.textContent     = btn.dataset.labelShow;
            if (iconShow) iconShow.style.display = '';
            if (iconHide) iconHide.style.display = 'none';
        } else {
            panel.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            if (label)    label.textContent     = btn.dataset.labelHide;
            if (iconShow) iconShow.style.display = 'none';
            if (iconHide) iconHide.style.display = '';
        }
    });
});

if (moderationForm && previewForm) {
    const previewBtn = previewForm.querySelector('button[type="submit"]');
    const saveBtn    = moderationForm.querySelector('button[type="submit"]');
    const lines      = (value) => value.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
    const notify = (message, type, persistent) => window.BaliScenicNotifications?.show({
        message, type, persistent, id: 'moderation-settings',
    });

    function collectRules() {
        const data = { mode: moderationForm.elements.mode.value, rules: {} };
        for (const fieldset of moderationForm.querySelectorAll('[data-moderation-rule]')) {
            const rule = { enabled: fieldset.querySelector('[name="enabled"]').checked };
            const threshold = fieldset.querySelector('[name="threshold"]');
            if (threshold) rule.threshold = Number(threshold.value);
            for (const locale of ['en', 'id']) {
                const kw = fieldset.querySelector('[name="' + locale + '"]');
                // Always collect the textarea value regardless of whether the panel is visible
                if (kw) rule[locale] = lines(kw.value);
            }
            data.rules[fieldset.dataset.moderationRule] = rule;
        }
        return data;
    }

    async function submitModerationSettings(isPreview) {
        if (isPreview && !moderationForm.reportValidity()) return;

        const form = isPreview ? previewForm : moderationForm;
        const data = collectRules();

        if (isPreview) {
            data.text            = previewForm.elements.text.value.trim();
            data.recent_comments = lines(previewForm.elements.recent_comments.value);
        } else {
            data.rule_version = Number(moderationForm.elements.rule_version.value);
        }

        const settingsResult = moderationForm.querySelector('[data-result]');
        const testPanel      = document.getElementById('mod-test-result');
        const testVerdict    = document.getElementById('mod-test-verdict');
        const testRules      = document.getElementById('mod-test-rules');

        saveBtn.disabled    = true;
        previewBtn.disabled = true;
        form.setAttribute('aria-busy', 'true');

        if (isPreview) {
            testPanel.style.display = 'none';
            testVerdict.textContent = '';
            testRules.textContent   = '';
        } else {
            settingsResult.textContent = '';
        }

        try {
            const response = await fetch(form.action, {
                method: isPreview ? 'POST' : 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                redirect: 'manual',
                body: JSON.stringify(data),
            });

            if (response.type === 'opaqueredirect' || response.status === 401 || response.status === 419) {
                notify(moderationForm.dataset.sessionEnded, 'error');
                return;
            }
            if (response.status === 409) {
                notify(moderationForm.dataset.conflict, 'warning', true);
                return;
            }

            const body = await response.json();

            if (!response.ok) {
                const errors = Object.values(body.errors ?? {}).flat().join(' ');
                if (isPreview) {
                    testVerdict.textContent = errors || moderationForm.dataset.failed;
                    testPanel.style.display = 'flex';
                } else if (errors) {
                    settingsResult.textContent = errors;
                } else {
                    notify(moderationForm.dataset.failed, 'error');
                }
                return;
            }

            if (isPreview) {
                testVerdict.textContent = body.decision === 'approve'
                    ? previewForm.dataset.approve
                    : previewForm.dataset.flag;
                testVerdict.className = 'mod-test-verdict mod-test-verdict--' + body.decision;
                testRules.textContent = (body.matched_rule_labels?.length)
                    ? previewForm.dataset.matchedLabel + ': ' + body.matched_rule_labels.join(', ')
                    : '';
                testPanel.style.display = 'flex';
            } else {
                moderationForm.elements.rule_version.value = body.rule_version;
                moderationForm.dispatchEvent(new Event('form-navigation:saved'));
                notify(moderationForm.dataset.saved, 'success');
            }
        } catch {
            const msg = moderationForm.dataset.failed;
            if (isPreview) {
                testVerdict.textContent = msg;
                testPanel.style.display = 'flex';
            } else {
                notify(msg, 'error');
            }
        } finally {
            saveBtn.disabled    = false;
            previewBtn.disabled = false;
            form.removeAttribute('aria-busy');
        }
    }

    moderationForm.addEventListener('submit', (e) => { e.preventDefault(); submitModerationSettings(false); });
    previewForm.addEventListener('submit',    (e) => { e.preventDefault(); submitModerationSettings(true); });

    moderationForm.querySelector('[data-result]').textContent = '';
    saveBtn.disabled    = false;
    previewBtn.disabled = false;
}
