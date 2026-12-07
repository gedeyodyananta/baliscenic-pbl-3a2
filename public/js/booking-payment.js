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

    const paymentFeedback = document.getElementById('payment-feedback');
    const paymentButton = document.getElementById('payWithMidtrans');
    const paymentSpinner = paymentButton?.querySelector('.payment-loading-indicator');

    function showPaymentFeedback(message, state) {
        if (!paymentFeedback) return;
        if (!paymentFeedback.hidden && paymentFeedback.textContent === message && paymentFeedback.dataset.state === state) return;

        paymentFeedback.textContent = message;
        paymentFeedback.dataset.state = state;
        paymentFeedback.hidden = false;
    }

    function clearPaymentFeedback() {
        if (!paymentFeedback) return;
        paymentFeedback.hidden = true;
        paymentFeedback.textContent = '';
        delete paymentFeedback.dataset.state;
    }

    function setPaymentBusy(isBusy) {
        if (!paymentButton) return;
        paymentButton.disabled = isBusy;
        paymentButton.setAttribute('aria-busy', isBusy ? 'true' : 'false');
        paymentButton.classList.toggle('is-loading', isBusy);
        if (paymentSpinner) paymentSpinner.hidden = !isBusy;
    }

    const confirmationTimeoutMs = 5 * 60 * 1000;
    const statusPollIntervalMs = 3000;
    const statusRequestTimeoutMs = 10000;
    let confirmationPollingStartedAt = Date.now();
    let confirmationPollingGeneration = 0;
    let confirmationPollingStopped = false;
    let bookingStatusPollTimer = null;

    function stopPaymentStatusPolling() {
        confirmationPollingStopped = true;
        if (bookingStatusPollTimer !== null) {
            window.clearTimeout(bookingStatusPollTimer);
            bookingStatusPollTimer = null;
        }
    }

    function showPaymentConfirmationTimeout() {
        stopPaymentStatusPolling();
        setPaymentBusy(false);
        showPaymentFeedback(paymentMessages.confirmationTimeout, 'confirmation-timeout');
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
        const requestTimeout = window.setTimeout(() => controller.abort(), statusRequestTimeoutMs);

        try {
            const response = await fetch(bookingStatusUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store',
                signal: controller.signal
            });

            if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
            if (!response.ok) {
                if (paymentFeedback?.dataset.state !== 'status-error') {
                    console.error('Booking status check failed.', response.status);
                }
                showPaymentFeedback(paymentMessages.statusCheckFailed, 'status-error');
            } else {
                const data = await response.json();
                if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
                if (paymentFeedback?.dataset.state === 'status-error') clearPaymentFeedback();

                if (data.payment_confirmed === true) {
                    stopPaymentStatusPolling();
                    window.location.replace(bookingUrl);
                    return;
                }

                if (data.terminal === true) {
                    stopPaymentStatusPolling();
                    setPaymentBusy(false);
                    window.location.replace(bookingUrl);
                    return;
                }
            }
        } catch (error) {
            if (generation !== confirmationPollingGeneration || confirmationPollingStopped) return;
            if (paymentFeedback?.dataset.state !== 'status-error') {
                console.error('Booking status check failed.', error);
            }
            showPaymentFeedback(paymentMessages.statusCheckFailed, 'status-error');
        } finally {
            window.clearTimeout(requestTimeout);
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

    startPaymentStatusPolling();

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
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            responseStatus = response.status;
            const data = await response.json();
            if (!response.ok) {
                if (response.status === 409) failureMessage = paymentMessages.paymentRequestPending;
                else if (response.status === 503) failureMessage = paymentMessages.configurationFailed;
                throw new Error('token-request-failed');
            }

            failureStage = 'snap-token-response';
            if (!data.snap_token) throw new Error('snap-token-missing');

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
                    showPaymentFeedback(paymentMessages.confirmationPending, 'confirmation-pending');
                    startPaymentStatusPolling();
                },
                onPending: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.paymentPending, 'payment-pending');
                    startPaymentStatusPolling();
                },
                onError: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.gatewayFailed, 'gateway-error');
                    startPaymentStatusPolling();
                },
                onClose: function () {
                    setPaymentBusy(false);
                    showPaymentFeedback(paymentMessages.windowClosed, 'closed');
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
            showPaymentFeedback(failureMessage, 'start-error');
        }
    });
})();
