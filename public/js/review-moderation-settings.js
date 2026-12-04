const moderationForm = document.getElementById('review-settings-form');
const previewForm = document.getElementById('review-preview-form');

if (moderationForm && previewForm) {
    const preview = previewForm.querySelector('button[type="submit"]');
    const save = moderationForm.querySelector('button[type="submit"]');
    const lines = (value) => value.split(/\r?\n/).map((line) => line.trim()).filter(Boolean);

    async function submitModerationSettings(isPreview) {
        if (isPreview && !moderationForm.reportValidity()) return;

        const form = isPreview ? previewForm : moderationForm;
        const result = form.querySelector('[data-result]');
        const fields = moderationForm.elements;
        const data = { mode: fields.mode.value, rules: {} };
        for (const fieldset of moderationForm.querySelectorAll('[data-moderation-rule]')) {
            const rule = { enabled: fieldset.querySelector('[name="enabled"]').checked };
            const threshold = fieldset.querySelector('[name="threshold"]');
            if (threshold) rule.threshold = Number(threshold.value);
            for (const locale of ['en', 'id']) {
                const keywords = fieldset.querySelector('[name="' + locale + '"]');
                if (keywords) rule[locale] = lines(keywords.value);
            }
            data.rules[fieldset.dataset.moderationRule] = rule;
        }
        if (isPreview) {
            data.text = previewForm.elements.text.value.trim();
            data.recent_comments = lines(previewForm.elements.recent_comments.value);
        } else {
            data.rule_version = Number(fields.rule_version.value);
        }

        save.disabled = true;
        preview.disabled = true;
        form.setAttribute('aria-busy', 'true');
        result.textContent = '';
        try {
            const response = await fetch(form.action, {
                method: isPreview ? 'POST' : 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                body: JSON.stringify(data),
            });
            if (response.status === 409) {
                result.textContent = moderationForm.dataset.conflict;
                return;
            }
            const body = await response.json();
            if (!response.ok) {
                result.textContent = Object.values(body.errors ?? {}).flat().join(' ') || moderationForm.dataset.failed;
                return;
            }
            if (isPreview) {
                const label = body.decision === 'approve' ? previewForm.dataset.approve : previewForm.dataset.flag;
                result.textContent = [label, ...body.matched_rule_labels].join(' · ');
            } else {
                fields.rule_version.value = body.rule_version;
                result.textContent = moderationForm.dataset.saved;
            }
        } catch {
            result.textContent = moderationForm.dataset.failed;
        } finally {
            save.disabled = false;
            preview.disabled = false;
            form.removeAttribute('aria-busy');
        }
    }

    moderationForm.addEventListener('submit', (event) => {
        event.preventDefault();
        submitModerationSettings(false);
    });
    previewForm.addEventListener('submit', (event) => {
        event.preventDefault();
        submitModerationSettings(true);
    });
    moderationForm.querySelector('[data-result]').textContent = '';
    save.disabled = false;
    preview.disabled = false;
}
