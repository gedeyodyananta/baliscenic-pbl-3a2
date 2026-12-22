(() => {
    const configEl = document.getElementById('booking-payment-config');
    if (!configEl) return;

    let config;
    try {
        config = JSON.parse(configEl.textContent || '{}');
    } catch {
        return;
    }

    const bookingUrl = config.bookingUrl;
    const bookingStatusUrl = config.bookingStatusUrl;
    const snapLanguage = config.snapLanguage || 'en';
    const paymentMessages = config.messages || {};

    const paymentButton = document.getElementById('payWithMidtrans');
    const paymentButtonLabel = paymentButton?.querySelector('[data-payment-cta-label]');
    const paymentSpinner = paymentButton?.querySelector('.payment-loading-indicator');
    const methodChangeButton = document.querySelector('[data-payment-method-change]');
    const pendingPaymentNote = document.querySelector('[data-payment-pending-note]');
    const paymentFeedback = document.querySelector('[data-payment-feedback]');
    const paymentSupport = document.querySelector('[data-payment-support]');
    const noticeId = 'booking-payment';
    const statusNoticeId = 'booking-status';
    let feedbackState;
    let statusCheckFailed = false;
    let methodChange;
    let changingMethod = false;
    let paymentBusy = false;
    let paymentLocked = false;

    function showPaymentFeedback(message, type = 'info', persistent) {
        if (feedbackState === message) return;
        feedbackState = message;
        if (paymentFeedback) {
            paymentFeedback.textContent = message;
            paymentFeedback.dataset.type = type;
            paymentFeedback.hidden = !message;
            if (paymentSupport) paymentSupport.hidden = !message || (type !== 'error' && message !== paymentMessages.changePending);
            return;
        }
        window.BaliScenicNotifications?.show({ message, type, persistent, id: noticeId });
    }

    function clearPaymentFeedback() {
        feedbackState = undefined;
        if (paymentFeedback) {
            paymentFeedback.hidden = true;
            paymentFeedback.textContent = '';
            if (paymentSupport) paymentSupport.hidden = true;
            return;
        }
        window.BaliScenicNotifications?.dismiss(noticeId);
    }

    function reportStatusFailure(reason) {
        if (statusCheckFailed) return;
        statusCheckFailed = true;
        console.error('Booking status check failed.', reason);
        window.BaliScenicNotifications?.show({ message: paymentMessages.statusCheckFailed, type: 'warning', id: statusNoticeId });
    }

    function updatePaymentControls() {
        if (paymentButton) {
            paymentButton.disabled = paymentBusy || changingMethod || paymentLocked || methodChange?.state === 'pending';
            paymentButton.setAttribute('aria-busy', paymentBusy ? 'true' : 'false');
            paymentButton.classList.toggle('is-loading', paymentBusy);
            if (paymentButtonLabel) {
                paymentButtonLabel.textContent = methodChange?.state === 'pending'
                    ? paymentMessages.waitingClosure
                    : methodChange?.state === 'ready'
                        ? paymentMessages.chooseNewMethod
                        : paymentMessages.continuePayment;
            }
            if (paymentSpinner) paymentSpinner.hidden = !paymentBusy;
        }
        if (methodChangeButton) {
            methodChangeButton.hidden = !methodChange?.url || methodChange?.state === 'ready' || paymentLocked;
            methodChangeButton.disabled = changingMethod || paymentBusy;
            methodChangeButton.setAttribute('aria-busy', changingMethod ? 'true' : 'false');
            methodChangeButton.textContent = changingMethod
                ? paymentMessages.changeCheckingBtn
                : methodChange?.state === 'pending'
                    ? paymentMessages.changeCheck
                    : paymentMessages.changeMethod;
        }
    }

    function setPaymentBusy(isBusy) {
        paymentBusy = isBusy;
        updatePaymentControls();
    }

    function updateMethodChange(next) {
        if (methodChange?.state === next?.state && methodChange?.url === next?.url) return;
        const hadFocus = document.activeElement === methodChangeButton;
        methodChange = next;
        updatePaymentControls();
        if (pendingPaymentNote && (next?.state === 'pending' || next?.state === 'ready')) pendingPaymentNote.hidden = true;

        if (next?.state === 'pending') showPaymentFeedback(paymentMessages.changePending, 'warning');
        else if (next?.state === 'ready') showPaymentFeedback(paymentMessages.changeReady);
        else if (feedbackState === paymentMessages.changeReady || feedbackState === paymentMessages.changePending) clearPaymentFeedback();

        if (hadFocus && next?.state === 'ready' && !paymentButton?.disabled) paymentButton?.focus();
    }

    function paymentRequestHeaders() {
        return {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'X-Requested-With': 'XMLHttpRequest'
        };
    }

    function openVerifiedTicket() {
        stopPaymentStatusPolling();
        window.BaliScenicNotifications?.onNextPage(bookingUrl, { type: 'success', message: paymentMessages.verified });
        window.location.replace(bookingUrl);
    }

    const confirmationTimeoutMs = 5 * 60 * 1000;
    const statusPollIntervalMs = 3000;
    const statusRequestTimeoutMs = 10000;
    let confirmationPollingStartedAt = Date.now();
    let confirmationPollingGeneration = 0;
    let confirmationPollingStopped = false;
    let bookingStatusPollTimer = null;
    let activeStatusController = null;

    function stopPaymentStatusPolling() {
        confirmationPollingStopped = true;
        if (activeStatusController !== null) {
            activeStatusController.abort();
            activeStatusController = null;
        }
        if (bookingStatusPollTimer !== null) {
            window.clearTimeout(bookingStatusPollTimer);
            bookingStatusPollTimer = null;
        }
    }

    function showPaymentConfirmationTimeout() {
        stopPaymentStatusPolling();
        setPaymentBusy(false);
        if (methodChange?.state === 'pending' || changingMethod || paymentLocked) return;
        showPaymentFeedback(paymentMessages.confirmationTimeout, 'warning', true);
    }

    function startPaymentStatusPolling() {
        confirmationPollingStartedAt = Date.now();
        confirmationPollingStopped = false;
        confirmationPollingGeneration += 1;

        if (bookingStatusPollTimer !== null) {
            window.clearTimeout(bookingStatusPollTimer);
            bookingStatusPollTimer = null;
        }

        checkPaymentStatus(confirmationPollingGeneration);
    }

    async function checkPaymentStatus(generation) {
        if (confirmationPollingStopped || generation !== confirmationPollingGeneration) return;
        if (Date.now() - confirmationPollingStartedAt >= confirmationTimeoutMs) {
            showPaymentConfirmationTimeout();
            return;
        }

        const controller = new AbortController();
        activeStatusController = controller;
        const requestTimeout = window.setTimeout(() => controller.abort(), statusRequestTimeoutMs);

        try {
            const response = await fetch(bookingStatusUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store',
                redirect: 'manual',
                signal: controller.signal
            });

            if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
            if (response.type === 'opaqueredirect' || response.status === 401 || response.status === 419) {
                stopPaymentStatusPolling();
                paymentLocked = true;
                setPaymentBusy(false);
                showPaymentFeedback(paymentMessages.sessionEnded, 'error');
                return;
            }
            if (!response.ok) {
                reportStatusFailure(response.status);
            } else {
                const data = await response.json();
                if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
                if (statusCheckFailed) {
                    statusCheckFailed = false;
                    window.BaliScenicNotifications?.dismiss(statusNoticeId);
                }

                if (data.payment_confirmed === true) {
                    openVerifiedTicket();
                    return;
                }

                if (data.terminal === true) {
                    stopPaymentStatusPolling();
                    setPaymentBusy(false);
                    window.BaliScenicNotifications?.onNextPage(bookingUrl, {
                        type: 'warning', message: config.terminalMessages?.[data.status], persistent: true,
                    });
                    window.location.replace(bookingUrl);
                    return;
                }

                if (!changingMethod && Object.hasOwn(data, 'method_change')) {
                    paymentLocked = data.payment_under_review === true;
                    updateMethodChange(data.method_change);
                    updatePaymentControls();
                    if (paymentLocked) showPaymentFeedback(paymentMessages.underReview, 'warning');
                }
            }
        } catch (error) {
            if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
            reportStatusFailure(error);
        } finally {
            window.clearTimeout(requestTimeout);
            if (activeStatusController === controller) activeStatusController = null;
        }

        if (Date.now() - confirmationPollingStartedAt >= confirmationTimeoutMs) {
            showPaymentConfirmationTimeout();
            return;
        }

        bookingStatusPollTimer = window.setTimeout(
            () => checkPaymentStatus(generation),
            statusPollIntervalMs
        );
    }

    updateMethodChange(config.methodChange);
    startPaymentStatusPolling();

    methodChangeButton?.addEventListener('click', async function () {
        if (methodChangeButton.disabled || !methodChange?.url) return;
        if (methodChange.state === 'available' && !window.confirm(paymentMessages.changeConfirm)) return;

        const url = methodChange.url;
        let restorePolling = true;
        stopPaymentStatusPolling();
        changingMethod = true;
        updatePaymentControls();
        showPaymentFeedback(paymentMessages.changeChecking);

        try {
            const response = await fetch(url, { method: 'POST', headers: paymentRequestHeaders(), redirect: 'manual' });
            if (response.type === 'opaqueredirect' || response.status === 401 || response.status === 419) {
                stopPaymentStatusPolling();
                restorePolling = false;
                paymentLocked = true;
                showPaymentFeedback(paymentMessages.sessionEnded, 'error');
                return;
            }
            const data = await response.json();
            if (data.payment_confirmed === true) {
                restorePolling = false;
                openVerifiedTicket();
                return;
            }
            if (!response.ok) {
                const message = response.status === 429 ? paymentMessages.changeRateLimited : data.message || paymentMessages.changeUnavailable;
                showPaymentFeedback(message, 'warning');
                return;
            }
            updateMethodChange(data.method_change);
            if (methodChange?.state === 'pending') showPaymentFeedback(paymentMessages.changePending, 'warning');
            if (methodChange?.state === 'ready') showPaymentFeedback(paymentMessages.changeReady);
        } catch {
            // The request may have reached the server. Poll before making the old payment available again.
            updateMethodChange({ state: 'pending', url });
            showPaymentFeedback(paymentMessages.changePending, 'warning');
        } finally {
            changingMethod = false;
            updatePaymentControls();
            if (restorePolling) startPaymentStatusPolling();
            if (methodChange?.state === 'ready' && !paymentButton?.disabled) paymentButton?.focus();
        }
    });

    paymentButton?.addEventListener('click', async function () {
        if (paymentButton.disabled) return;

        let failureStage = 'token-request';
        let responseStatus = null;
        let failureMessage = paymentMessages.startFailed;
        clearPaymentFeedback();
        setPaymentBusy(true);
        try {
            const response = await fetch(paymentButton.dataset.url, {
                method: 'POST',
                headers: paymentRequestHeaders(),
                redirect: 'manual',
            });
            responseStatus = response.status;
            if (response.type === 'opaqueredirect' || responseStatus === 401 || responseStatus === 419) {
                stopPaymentStatusPolling();
                paymentLocked = true;
                setPaymentBusy(false);
                showPaymentFeedback(paymentMessages.sessionEnded, 'error');
                return;
            }
            const data = await response.json();
            if (!response.ok) {
                if (response.status === 409) failureMessage = data.message || paymentMessages.paymentRequestPending;
                else if (response.status === 422 && methodChange?.state === 'ready') failureMessage = data.message || failureMessage;
                else if (response.status === 503) failureMessage = paymentMessages.configurationFailed;
                throw new Error('token-request-failed');
            }

            failureStage = 'snap-token-response';
            if (!data.snap_token) throw new Error('snap-token-missing');
            updateMethodChange(data.method_change);

            failureStage = 'snap-js';
            if (!window.snap || typeof window.snap.pay !== 'function') {
                failureMessage = paymentMessages.snapUnavailable;
                throw new Error('snap-js-unavailable');
            }

            failureStage = 'snap-pay';
            window.snap.pay(data.snap_token, {
                language: snapLanguage,
                onSuccess: function () {
                    setPaymentBusy(true);
                    showPaymentFeedback(paymentMessages.confirmationPending, 'info', true);
                    startPaymentStatusPolling();
                },
                onPending: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.paymentPending, 'info');
                    startPaymentStatusPolling();
                },
                onError: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.gatewayFailed, 'error');
                    startPaymentStatusPolling();
                },
                onClose: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.windowClosed);
                    startPaymentStatusPolling();
                }
            });
        } catch (error) {
            console.error('Midtrans Snap launch failed.', {
                stage: failureStage,
                responseStatus,
                errorName: error instanceof Error ? error.name : 'UnknownError'
            });
            setPaymentBusy(false);
            showPaymentFeedback(failureMessage, responseStatus === 409 ? 'warning' : 'error', true);
        }
    });
})();
