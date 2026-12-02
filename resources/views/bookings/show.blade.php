@extends('layouts.app')
@section('title', __('app.booking_title') . ' | Bali Scenic')
@section('body_class', 'page-booking page-booking--show' . ($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT ? ' page-payment' : '') . (in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_COMPLETED], true) && $booking->hasVerifiedPayment() ? ' page-eticket' : ''))
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
<link rel="stylesheet" href="{{ asset('css/booking-flow.css') }}?v={{ filemtime(public_path('css/booking-flow.css')) }}">
<link rel="stylesheet" href="{{ asset('css/eticket.css') }}?v={{ filemtime(public_path('css/eticket.css')) }}">
@if($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
    <link rel="stylesheet" href="{{ asset('css/payment-page.css') }}?v={{ filemtime(public_path('css/payment-page.css')) }}">
@endif
@endsection

@section('content')
@php
    use App\Models\Booking;
    $isPaid = in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED])
        && $booking->hasVerifiedPayment();
    $isAwaitingPayment = $booking->status === Booking::STATUS_AWAITING_PAYMENT;
    $hasPendingPayment = $isAwaitingPayment && $booking->paymentAttempts->contains(
        fn ($attempt) => $attempt->status === 'pending' && $attempt->transaction_status === 'pending'
    );
@endphp
<section class="usr-section booking-flow booking-flow--show">
    <div class="container-page booking-flow__container">
        @include('bookings.partials.progress', ['currentStep' => $isPaid ? 3 : 2])

        <header class="booking-flow__heading booking-flow__show-heading">
            <div class="booking-flow__heading-copy">
                <p class="booking-flow__kicker">{{ __('app.booking_title') }}</p>
                <h1>
                    @if($isPaid)
                        {{ app()->getLocale() === 'id' ? 'Tiket masuk' : 'Entry ticket' }}
                    @elseif($isAwaitingPayment)
                        {{ app()->getLocale() === 'id' ? 'Selesaikan pembayaran' : 'Complete your payment' }}
                    @else
                        {{ app()->getLocale() === 'id' ? 'Detail pemesanan' : 'Booking details' }}
                    @endif
                </h1>
                @unless($isPaid)
                    <p class="booking-flow__intro">
                        <span class="booking-flow__intro-booking">
                            {{ __('app.booking_title') }}: <strong class="booking-flow__intro-code">{{ $booking->booking_code }}</strong>
                        </span>
                        <span class="booking-flow__intro-separator" aria-hidden="true">·</span>
                        <span class="booking-flow__intro-created">
                            {{ __('app.booking_created') }} {{ $booking->created_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                        </span>
                    </p>
                @endunless
            </div>
            @unless($isPaid)
                <div class="booking-flow__status" id="payment-status" role="status">
                    <i class="fa-regular {{ $isAwaitingPayment ? 'fa-clock' : 'fa-circle-check' }}" aria-hidden="true"></i>
                    <span>{{ $hasPendingPayment
                        ? (app()->getLocale() === 'id' ? 'Menunggu konfirmasi pembayaran' : 'Payment pending confirmation')
                        : Booking::statusLabel($booking->status) }}</span>
                </div>
            @endunless
        </header>

        @if($isPaid)
            <article class="bk-eticket booking-flow__ticket" aria-labelledby="ticket-heading">
                <header class="bk-eticket-header">
                    <div class="bk-eticket-branding">
                        <x-brand-logo variant="dark" class="bk-eticket-brand" width="210" height="99" />
                        <span class="bk-eticket-brand-sub" id="ticket-heading">
                            {{ app()->getLocale() === 'id' ? 'Tiket masuk resmi' : 'Official entry pass' }}
                        </span>
                    </div>
                    <span class="bk-eticket-confirmed-badge" id="payment-status" role="status">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        {{ app()->getLocale() === 'id' ? 'Pembayaran terverifikasi' : 'Payment verified' }}
                    </span>
                </header>

                <div class="bk-eticket-body">
                    <div class="bk-eticket-dest-row">
                        @php
                            $ticketPhoto = $booking->destination?->photos->first();
                            $ticketPhotoExists = $ticketPhoto && (
                                str_starts_with($ticketPhoto->image_path, 'images/')
                                    ? file_exists(public_path($ticketPhoto->image_path))
                                    : \Illuminate\Support\Facades\Storage::disk('public')->exists($ticketPhoto->image_path)
                            );
                        @endphp
                        @if($ticketPhotoExists)
                            <img src="{{ $ticketPhoto->url }}" alt="{{ $booking->destination->localizedName() }}" class="bk-eticket-thumb" width="160" height="120">
                        @endif
                        <div>
                            <span class="bk-eticket-dest-label">{{ app()->getLocale() === 'id' ? 'Destinasi' : 'Destination' }}</span>
                            <p class="bk-eticket-dest-name">
                                {{ $booking->destination?->localizedName() ?? (app()->getLocale() === 'id' ? 'Destinasi' : 'Destination') }}
                            </p>
                            <p class="bk-eticket-dest-loc">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                {{ $booking->destination?->location ?? 'Bali' }}, Indonesia
                            </p>
                        </div>
                    </div>

                    <div class="bk-eticket-grid">
                        <div class="bk-eticket-cell">
                            <span class="bk-eticket-cell-label">{{ app()->getLocale() === 'id' ? 'Tanggal kunjungan' : 'Visit date' }}</span>
                            <span class="bk-eticket-cell-value">{{ $booking->visit_date->locale(app()->getLocale())->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="bk-eticket-cell">
                            <span class="bk-eticket-cell-label">{{ app()->getLocale() === 'id' ? 'Nama pelanggan' : 'Customer' }}</span>
                            <span class="bk-eticket-cell-value">{{ $booking->customer_name }}</span>
                        </div>
                        <div class="bk-eticket-cell">
                            <span class="bk-eticket-cell-label">{{ __('app.booking_num_tickets') }}</span>
                            <span class="bk-eticket-cell-value">{{ $booking->ticket_quantity }}</span>
                        </div>
                        <div class="bk-eticket-cell">
                            <span class="bk-eticket-cell-label">{{ app()->getLocale() === 'id' ? 'Total dibayar' : 'Total paid' }}</span>
                            <span class="bk-eticket-cell-value">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="bk-eticket-perf" aria-hidden="true"></div>
                    <div class="bk-eticket-code-row">
                        <div>
                            <span class="bk-eticket-cell-label">{{ app()->getLocale() === 'id' ? 'Kode booking' : 'Booking code' }}</span>
                            <span class="bk-eticket-code" id="booking-code">{{ $booking->booking_code }}</span>
                        </div>
                        <div class="bk-eticket-verify-note">
                            <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                            <span>{{ app()->getLocale() === 'id'
                                ? 'Tunjukkan tiket ini kepada petugas di pintu masuk.'
                                : 'Show this ticket to staff at the entrance.' }}</span>
                        </div>
                    </div>
                </div>
            </article>

            <div class="eticket-actions" role="group" aria-label="{{ app()->getLocale() === 'id' ? 'Tindakan tiket' : 'Ticket actions' }}">
                <button type="button" class="eticket-action eticket-action--primary" id="download-ticket"
                        data-export-title="{{ app()->getLocale() === 'id' ? 'E-tiket Bali Scenic' : 'Bali Scenic e-ticket' }}"
                        data-download-message="{{ app()->getLocale() === 'id' ? 'Unduhan tiket HTML dimulai.' : 'HTML ticket download started.' }}"
                        data-download-error="{{ app()->getLocale() === 'id' ? 'Tiket tidak dapat diunduh. Silakan gunakan Cetak.' : 'The ticket could not be downloaded. Please use Print instead.' }}">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                    <span>{{ app()->getLocale() === 'id' ? 'Unduh tiket' : 'Download ticket' }}</span>
                </button>
                <button type="button" class="eticket-action" id="print-ticket" onclick="window.print()">
                    <i class="fa-solid fa-print" aria-hidden="true"></i>
                    <span>{{ app()->getLocale() === 'id' ? 'Cetak tiket' : 'Print ticket' }}</span>
                </button>
                <button type="button" class="eticket-action" id="copy-booking-code"
                        data-copy-success="{{ app()->getLocale() === 'id' ? 'Kode pemesanan berhasil disalin.' : 'Booking code copied.' }}"
                        data-copy-error="{{ app()->getLocale() === 'id' ? 'Kode tidak dapat disalin. Pilih kode pemesanan lalu salin secara manual.' : 'Could not copy the booking code. Select the code and copy it manually.' }}">
                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    <span>{{ app()->getLocale() === 'id' ? 'Salin kode pemesanan' : 'Copy booking code' }}</span>
                </button>
            </div>
            <p class="eticket-actions__note">
                {{ app()->getLocale() === 'id'
                    ? 'Unduhan menyimpan salinan HTML yang dapat dibuka dan dicetak.'
                    : 'Download saves an HTML copy you can open and print.' }}
            </p>
            <p class="eticket-action-feedback" id="ticket-action-feedback" role="status" aria-live="polite"></p>
            <script src="{{ asset('js/eticket-actions.js') }}?v={{ filemtime(public_path('js/eticket-actions.js')) }}" defer></script>
        @else
            <div class="booking-flow__layout booking-flow__layout--payment">
                <aside class="booking-flow__order" aria-labelledby="payment-summary-title">
                    <h2 class="booking-flow__summary-title" id="payment-summary-title">
                        {{ app()->getLocale() === 'id' ? 'Ringkasan pesanan' : 'Order summary' }}
                    </h2>
                    @if($booking->destination)
                        @php $orderImage = $booking->destination->cardImageUrl(); @endphp
                        <div class="booking-flow__summary-destination">
                            @if($orderImage)
                                <img src="{{ $orderImage }}" alt="" class="booking-flow__summary-thumb" width="76" height="64">
                            @else
                                <span class="booking-flow__summary-thumb booking-flow__summary-thumb--fallback" aria-hidden="true"></span>
                            @endif
                            <div class="booking-flow__summary-place">
                                <p class="bk-summary-dest-name">{{ $booking->destination->localizedName() }}</p>
                                <p class="bk-summary-dest-date">{{ $booking->destination->location ?? 'Bali' }}, Indonesia</p>
                            </div>
                        </div>
                    @endif
                    <div class="bk-summary-divider"></div>
                    <div class="bk-summary-rows">
                        <div class="bk-summary-row">
                            <span>{{ __('app.booking_visit_date') }}</span>
                            <span>{{ $booking->visit_date->locale(app()->getLocale())->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="bk-summary-row">
                            <span>{{ __('app.booking_num_tickets') }}</span>
                            <span>{{ $booking->ticket_quantity }}</span>
                        </div>
                        @if($booking->destination)
                            <div class="bk-summary-row">
                                <span>{{ app()->getLocale() === 'id' ? 'Harga per tiket' : 'Price per ticket' }}</span>
                                <span>Rp{{ number_format($booking->destination->ticket_price, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="bk-summary-row">
                            <span>{{ __('app.booking_subtotal') }}</span>
                            <span>Rp{{ number_format($booking->subtotal_amount, 0, ',', '.') }}</span>
                        </div>
                        @if((float) $booking->discount_amount > 0)
                            <div class="bk-summary-row">
                                <span>{{ __('app.voucher_discount') }}</span>
                                <span>-Rp{{ number_format($booking->discount_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="bk-summary-row">
                                <span>{{ __('app.voucher_code') }}</span>
                                <span>{{ $booking->voucher?->code }}</span>
                            </div>
                        @endif
                        <div class="bk-summary-row">
                            <strong>{{ __('app.booking_total') }}</strong>
                            <strong>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </aside>

                <div class="booking-flow__main">
                    @if($isAwaitingPayment && $booking->payment_deadline)
                        <p class="booking-flow__deadline">
                            <strong>{{ __('app.booking_payment_deadline') }}:</strong>
                            {{ $booking->payment_deadline->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                        </p>
                    @endif

                    @if($isAwaitingPayment)
                        <section class="booking-flow__payment-panel payment-panel" aria-labelledby="payment-panel-title">
                            <div class="payment-amount">
                                <span class="payment-amount__label">{{ app()->getLocale() === 'id' ? 'Jumlah yang dibayar' : 'Amount to pay' }}</span>
                                <p class="payment-amount__value">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                            </div>
                            <h2 class="booking-flow__panel-title" id="payment-panel-title">
                                {{ app()->getLocale() === 'id' ? 'Pembayaran melalui Midtrans Snap' : 'Pay with Midtrans Snap' }}
                            </h2>
                            @if($hasPendingPayment)
                                <p class="payment-pending-note" role="status">
                                    {{ app()->getLocale() === 'id'
                                        ? 'Midtrans mencatat pembayaran ini masih menunggu. Status pemesanan akan diperbarui setelah pembayaran dikonfirmasi.'
                                        : 'Midtrans has marked this payment as pending. Your booking will update after the payment is confirmed.' }}
                                </p>
                            @endif
                            <p class="booking-flow__payment-copy">
                                {{ app()->getLocale() === 'id'
                                    ? 'Pilih metode pembayaran di Midtrans Snap, lalu ikuti petunjuk yang tampil.'
                                    : 'Choose a payment method in Midtrans Snap, then follow the instructions shown there.' }}
                            </p>
                            <button type="button" id="payWithMidtrans" class="bk-submit-btn" data-url="{{ route('bookings.payment.token', $booking->booking_code) }}" aria-busy="false">
                                <span>{{ app()->getLocale() === 'id' ? 'Lanjutkan ke pembayaran' : 'Continue to payment' }}</span>
                                <span class="payment-loading-indicator" aria-hidden="true" hidden></span>
                            </button>
                            <p class="payment-feedback" id="payment-feedback" role="status" aria-live="polite" hidden></p>

                        </section>
                        <section class="payment-instructions" id="payment-instructions" aria-labelledby="payment-instructions-title">
                            <h2 id="payment-instructions-title">{{ app()->getLocale() === 'id' ? 'Langkah pembayaran' : 'Payment steps' }}</h2>
                            <ol>
                                <li>{{ app()->getLocale() === 'id' ? 'Lanjutkan ke Midtrans Snap untuk melihat metode yang tersedia.' : 'Continue to Midtrans Snap to see the available methods.' }}</li>
                                <li>{{ app()->getLocale() === 'id' ? 'Pilih metode dan ikuti petunjuk yang diberikan.' : 'Choose a method and follow its instructions.' }}</li>
                            </ol>
                            <p>{{ app()->getLocale() === 'id' ? 'Status pemesanan akan diperbarui setelah pembayaran dikonfirmasi.' : 'Your booking status will update after the payment is confirmed.' }}</p>
                        </section>
                    @endif

                    <section class="booking-flow__visitor" aria-labelledby="visitor-details-title">
                        <h2 class="booking-flow__subheading" id="visitor-details-title">
                            {{ app()->getLocale() === 'id' ? 'Data pemesan' : 'Visitor details' }}
                        </h2>
                        <div class="booking-flow__visitor-grid">
                            <div class="booking-flow__visitor-item">
                                <span class="booking-flow__visitor-label">{{ __('app.booking_booker_name') }}</span>
                                <span class="booking-flow__visitor-value">{{ $booking->customer_name }}</span>
                            </div>
                            <div class="booking-flow__visitor-item">
                                <span class="booking-flow__visitor-label">{{ __('app.booking_email') }}</span>
                                <span class="booking-flow__visitor-value">{{ $booking->email }}</span>
                            </div>
                            <div class="booking-flow__visitor-item">
                                <span class="booking-flow__visitor-label">{{ __('app.booking_phone') }}</span>
                                <span class="booking-flow__visitor-value">{{ $booking->phone }}</span>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        @endif

        @if($booking->reason)
            <div class="booking-flow__reason">
                <strong>{{ __('app.booking_note') }}</strong>
                <p>{{ $booking->reason }}</p>
            </div>
        @endif

        @if($booking->paymentAttempts->count() > 0)
            <section class="booking-flow__history" aria-labelledby="payment-history-title">
                <h2 class="booking-flow__subheading" id="payment-history-title">{{ __('app.booking_payment_history') }}</h2>
                @foreach($booking->paymentAttempts as $attempt)
                    <div class="bk-payment-row">
                        <div class="bk-payment-row-info">
                            <p class="bk-payment-method">{{ $attempt->payment_type ?? 'Midtrans Snap' }}</p>
                            <p class="bk-payment-date">
                                {{ app()->getLocale() === 'id' ? 'Dibuat' : 'Created' }}:
                                {{ $attempt->created_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                            </p>
                            @if($attempt->transaction_id)
                                <p class="bk-payment-reason">{{ app()->getLocale() === 'id' ? 'Transaksi' : 'Transaction' }}: {{ $attempt->transaction_id }}</p>
                            @endif
                        </div>
                        <span class="bk-payment-status" style="background:{{ $attempt->status === 'paid' ? '#d1fae5' : '#fef3cd' }}; color:{{ $attempt->status === 'paid' ? '#065f46' : '#92400e' }};">
                            {{ ucfirst($attempt->transaction_status ?? $attempt->status) }}
                        </span>
                    </div>
                @endforeach
            </section>
        @endif

        @if($booking->canReview() || $booking->review)
            <section class="booking-flow__review" aria-labelledby="review-title">
                @if($booking->canReview())
                    <h2 class="booking-flow__subheading" id="review-title">{{ __('app.booking_share_experience') }}</h2>
                    <p class="booking-flow__review-copy">{{ __('app.booking_completed_text') }}</p>
                    <a href="{{ route('reviews.create', ['booking_code' => $booking->booking_code]) }}" class="bk-submit-btn">
                        {{ __('app.booking_write_review') }}
                    </a>
                @else
                    <h2 class="booking-flow__subheading" id="review-title">{{ __('app.booking_your_review') }}</h2>
                    <div class="booking-flow__review-stars" aria-label="{{ $booking->review->rating }} {{ app()->getLocale() === 'id' ? 'bintang' : 'stars' }}">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star" aria-hidden="true" style="color:{{ $i <= $booking->review->rating ? '#795d19' : '#767b75' }};"></i>
                        @endfor
                    </div>
                    <p class="booking-flow__review-copy">{{ $booking->review->comment ?? '' }}</p>
                    <p class="booking-flow__review-copy">
                        {{ __('app.booking_review_status') }}:
                        {{ $booking->review->status === \App\Models\Review::STATUS_APPROVED
                            ? __('app.booking_review_approved')
                            : __('app.booking_review_waiting') }}
                    </p>
                @endif
            </section>
        @endif

        <div class="booking-flow__back-row">
            <a href="{{ route('profile.bookings') }}" class="bk-back-link">{{ __('app.booking_back_to_list') }}</a>
        </div>
    </div>
</section>
@endsection

@section('scripts')
@if($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
<script src="{{ config('midtrans.is_production')
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
const bookingUrl = @json(route('bookings.show', $booking->booking_code));
const bookingStatusUrl = @json(route('bookings.status', $booking->booking_code));

const paymentFeedback = document.getElementById('payment-feedback');
const paymentButton = document.getElementById('payWithMidtrans');
const paymentSpinner = paymentButton?.querySelector('.payment-loading-indicator');
const paymentMessages = {
    startFailed: @json(app()->getLocale() === 'id' ? 'Midtrans Snap tidak dapat dibuka. Periksa koneksi Anda, lalu coba lagi.' : 'Midtrans Snap could not be opened. Check your connection and try again.'),
    configurationFailed: @json(app()->getLocale() === 'id' ? 'Pembayaran tidak tersedia karena konfigurasi lingkungan belum sesuai. Silakan hubungi pengelola.' : 'Payments are unavailable because the configured Midtrans environment does not match. Please contact support.'),
    snapUnavailable: @json(app()->getLocale() === 'id' ? 'Formulir pembayaran aman tidak dapat dimuat. Periksa koneksi atau pemblokir konten di browser Anda, lalu coba lagi.' : 'The secure payment form could not load. Check your connection or browser content blocker, then try again.'),
    gatewayFailed: @json(app()->getLocale() === 'id' ? 'Midtrans belum dapat menyelesaikan pembayaran. Anda dapat mencoba lagi.' : 'Midtrans could not complete the payment. You can try again.'),
    windowClosed: @json(app()->getLocale() === 'id' ? 'Jendela pembayaran ditutup. Anda dapat membukanya kembali kapan saja.' : 'The payment window was closed. You can reopen it when you are ready.'),
    confirmationPending: @json(app()->getLocale() === 'id' ? 'Pembayaran diterima oleh Midtrans. Kami sedang menunggu konfirmasi aman sebelum membuka tiket.' : 'Midtrans reported a successful payment. We are waiting for secure confirmation before opening your ticket.'),
    paymentPending: @json(app()->getLocale() === 'id' ? 'Pembayaran masih diproses. Tiket akan tersedia setelah pembayaran dikonfirmasi.' : 'Payment is still processing. Your ticket will appear after payment is confirmed.'),
    confirmationTimeout: @json(app()->getLocale() === 'id' ? 'Pembayaran belum dapat dikonfirmasi dalam 5 menit. Statusnya mungkin masih diproses. Muat ulang halaman atau periksa pemesanan Anda nanti; tiket hanya tersedia setelah pembayaran terverifikasi.' : 'Payment could not be confirmed within 5 minutes. It may still be processing. Refresh this page or check your bookings later; the ticket appears only after payment is verified.'),
    paymentRequestPending: @json(app()->getLocale() === 'id' ? 'Permintaan pembayaran masih diproses atau status pemesanan sudah berubah. Muat ulang halaman untuk memeriksa status terbaru sebelum mencoba lagi.' : 'A payment request is still processing or the booking status has changed. Refresh the page to check its current status before trying again.'),
    statusCheckFailed: @json(app()->getLocale() === 'id' ? 'Status pembayaran belum dapat diperbarui. Kami akan mencoba lagi.' : 'Payment status could not be refreshed. We will keep trying.')
};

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
            language: @json(app()->getLocale() === 'id' ? 'id' : 'en'),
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
</script>
@endif
@endsection
