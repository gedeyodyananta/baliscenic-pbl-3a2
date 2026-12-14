@extends('layouts.app')
@section('title', __('app.booking_title') . ' | Bali Scenic')
@section('body_class', 'page-booking page-booking--show' . ($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT ? ' page-payment' : '') . (in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_COMPLETED], true) && $booking->hasVerifiedPayment() ? ' page-eticket' : ''))
@section('styles')
<x-stylesheet file="customer-area.css" />
<x-stylesheet file="booking-flow.css" />
<x-stylesheet file="eticket.css" />
@if($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
    <x-stylesheet file="payment-page.css" />
@endif
@endsection

@section('content')
@php
    use App\Models\Booking;
    use App\Support\Rupiah;
    $isPaid = in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED])
        && $booking->hasVerifiedPayment();
    $paymentUnderReview = !$isPaid && $booking->paymentAttempts->contains(
        fn ($attempt) => $attempt->status === 'paid' && $attempt->reconciliation_issue !== null
    );
    $isAwaitingPayment = !$paymentUnderReview && $booking->status === Booking::STATUS_AWAITING_PAYMENT;
    $hasEnded = in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true);
    $hasPendingPayment = $isAwaitingPayment && $booking->paymentAttempts->contains(
        fn ($attempt) => $attempt->status === 'pending' && $attempt->transaction_status === 'pending'
    );
@endphp
<section class="usr-section booking-flow booking-flow--show">
    <div class="container-page booking-flow__container">
        @include('bookings.partials.progress', [
            'currentStep' => $isPaid || $hasEnded ? null : 2,
            'allStepsComplete' => $isPaid,
            'ended' => $hasEnded,
        ])

        <header class="booking-flow__heading booking-flow__show-heading">
            <div class="booking-flow__heading-copy">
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
                            {{ __('app.booking_code') }}: <strong class="booking-flow__intro-code">{{ $booking->booking_code }}</strong>
                        </span>
                        <span class="booking-flow__intro-separator" aria-hidden="true">·</span>
                        <span class="booking-flow__intro-created">
                            {{ __('app.booking_created') }} {{ $booking->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA
                        </span>
                    </p>
                @endunless
            </div>
            @unless($isPaid)
                <x-booking-status-badge :status="$booking->status" :pending-confirmation="$hasPendingPayment"
                                        id="payment-status" role="status" />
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
                                {{ $booking->destination?->displayLocation('Bali') ?? 'Bali' }}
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
                            <span class="bk-eticket-cell-value">{{ Rupiah::format($booking->total_amount) }}</span>
                        </div>
                    </div>

                    <div class="bk-eticket-perf" aria-hidden="true"></div>
                    <div class="bk-eticket-code-row">
                        <div>
                            <span class="bk-eticket-cell-label">{{ __('app.booking_code') }}</span>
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
                <button type="button" class="eticket-action eticket-action--primary" id="download-ticket" aria-describedby="ticket-download-format"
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
                    <span>{{ __('app.booking_code_copy') }}</span>
                </button>
            </div>
            <p class="eticket-actions__note" id="ticket-download-format">
                {{ app()->getLocale() === 'id'
                    ? 'Unduhan menyimpan salinan HTML yang dapat dibuka dan dicetak.'
                    : 'Download saves an HTML copy you can open and print.' }}
            </p>
            <script src="{{ asset('js/eticket-actions.js') }}?v={{ filemtime(public_path('js/eticket-actions.js')) }}" defer></script>
        @else
            <div class="booking-flow__layout booking-flow__layout--payment">
                @if($isAwaitingPayment || $paymentUnderReview)
                    <div class="booking-flow__payment-action">
                        @if($paymentUnderReview)
                            <p class="payment-pending-note" role="status">{{ __('app.booking_payment_review_pending') }}</p>
                        @endif
                        @if($isAwaitingPayment)
                            <section class="booking-flow__payment-panel payment-panel" aria-labelledby="payment-panel-title">
                                <div class="payment-amount">
                                    <span class="payment-amount__label">{{ app()->getLocale() === 'id' ? 'Jumlah yang dibayar' : 'Amount to pay' }}</span>
                                    <p class="payment-amount__value">{{ Rupiah::format($booking->total_amount) }}</p>
                                </div>
                                @if($booking->payment_deadline)
                                    @php
                                        $deadline = $booking->payment_deadline->timezone(\App\Support\BaliTime::TIMEZONE);
                                    @endphp
                                    <p class="booking-flow__deadline" id="payment-deadline">
                                        <strong>{{ __('app.booking_payment_deadline') }}</strong>
                                        <time datetime="{{ $deadline->toIso8601String() }}">
                                            {{ $deadline->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA
                                        </time>
                                    </p>
                                @endif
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
                                <button type="button" id="payWithMidtrans" class="bk-submit-btn" data-url="{{ route('bookings.payment.token', $booking->booking_code) }}" aria-busy="false"
                                        @if($booking->payment_deadline) aria-describedby="payment-deadline" @endif>
                                    <span>{{ app()->getLocale() === 'id' ? 'Lanjutkan ke pembayaran' : 'Continue to payment' }}</span>
                                    <span class="payment-loading-indicator" aria-hidden="true" hidden></span>
                                </button>

                                <div class="payment-panel__feedback" aria-live="polite" aria-atomic="true">
                                    <p data-payment-feedback hidden></p>
                                </div>
                                <a class="payment-panel__help" data-payment-support href="{{ route('contact') }}#contact-form" hidden>
                                    {{ __('app.booking_payment_contact_support') }}
                                </a>
                                <p class="booking-flow__payment-disclosure" id="payment-instructions">
                                    {{ __('app.booking_payment_ticket_after_confirmation') }}
                                </p>

                                @if($booking->canBeCancelledByCustomer())
                                    <form method="POST" action="{{ route('bookings.cancel', $booking->booking_code) }}" class="booking-cancel-form" onsubmit="return confirm('{{ app()->getLocale() === 'id' ? 'Batalkan pemesanan ini?' : 'Cancel this booking?' }}')">
                                        @csrf
                                        <button type="submit" class="booking-cancel-btn">
                                            {{ __('app.booking_cancel_action') }}
                                        </button>
                                    </form>
                                @endif

                            </section>
                        @endif
                    </div>
                @endif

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
                                <p class="bk-summary-dest-date">{{ $booking->destination->displayLocation('Bali') }}</p>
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
                        @if($booking->ticket_quantity > 0)
                            <div class="bk-summary-row">
                                <span>{{ app()->getLocale() === 'id' ? 'Harga per tiket' : 'Price per ticket' }}</span>
                                <span>{{ Rupiah::format($booking->subtotal_amount / $booking->ticket_quantity) }}</span>
                            </div>
                        @endif
                        <div class="bk-summary-row">
                            <span>{{ __('app.booking_subtotal') }}</span>
                            <span>{{ Rupiah::format($booking->subtotal_amount) }}</span>
                        </div>
                        @if((float) $booking->discount_amount > 0)
                            <div class="bk-summary-row">
                                <span>{{ __('app.voucher_discount') }}</span>
                                <span>-{{ Rupiah::format($booking->discount_amount) }}</span>
                            </div>
                        @endif
                        <div class="bk-summary-row">
                            <strong>{{ __('app.booking_total') }}</strong>
                            <strong>{{ Rupiah::format($booking->total_amount) }}</strong>
                        </div>
                    </div>
                </aside>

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
                                {{ $attempt->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA
                            </p>
                            @if($attempt->transaction_id)
                                <p class="bk-payment-reason">{{ app()->getLocale() === 'id' ? 'Transaksi' : 'Transaction' }}: {{ $attempt->transaction_id }}</p>
                            @endif
                        </div>
                        @include('bookings.partials.payment-attempt-status')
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
                        {{ $booking->review ? __('review.edit_resubmit') : __('app.booking_write_review') }}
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
                        {{ __('review.'.($booking->review->moderationState() === 'unpublished'
                            ? 'unpublished_status' : $booking->review->moderationState())) }}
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
@php
    $paymentConfig = [
        'bookingUrl' => route('bookings.show', $booking->booking_code),
        'bookingStatusUrl' => route('bookings.status', $booking->booking_code),
        'snapLanguage' => app()->getLocale() === 'id' ? 'id' : 'en',
        'terminalMessages' => [
            \App\Models\Booking::STATUS_EXPIRED => __('app.booking_expired_notice'),
            \App\Models\Booking::STATUS_CANCELLED => __('app.booking_cancelled_notif_title'),
        ],
        'messages' => [
            'verified' => __('app.booking_payment_verified_notif_title'),
            'sessionEnded' => __('app.auth_session_ended'),
            'startFailed' => app()->getLocale() === 'id' ? 'Midtrans Snap tidak dapat dibuka. Periksa koneksi Anda, lalu coba lagi.' : 'Midtrans Snap could not be opened. Check your connection and try again.',
            'configurationFailed' => __('app.booking_payment_temporarily_unavailable'),
            'snapUnavailable' => app()->getLocale() === 'id' ? 'Formulir pembayaran aman tidak dapat dimuat. Periksa koneksi atau pemblokir konten di browser Anda, lalu coba lagi.' : 'The secure payment form could not load. Check your connection or browser content blocker, then try again.',
            'gatewayFailed' => app()->getLocale() === 'id' ? 'Midtrans belum dapat menyelesaikan pembayaran. Anda dapat mencoba lagi.' : 'Midtrans could not complete the payment. You can try again.',
            'windowClosed' => app()->getLocale() === 'id' ? 'Jendela pembayaran ditutup. Anda dapat membukanya kembali kapan saja.' : 'The payment window was closed. You can reopen it when you are ready.',
            'confirmationPending' => app()->getLocale() === 'id' ? 'Pembayaran diterima oleh Midtrans. Kami sedang menunggu konfirmasi aman sebelum membuka tiket.' : 'Midtrans reported a successful payment. We are waiting for secure confirmation before opening your ticket.',
            'paymentPending' => app()->getLocale() === 'id' ? 'Pembayaran masih diproses. Tiket akan tersedia setelah pembayaran dikonfirmasi.' : 'Payment is still processing. Your ticket will appear after payment is confirmed.',
            'confirmationTimeout' => app()->getLocale() === 'id' ? 'Pembayaran belum dapat dikonfirmasi dalam 5 menit. Statusnya mungkin masih diproses. Muat ulang halaman atau periksa pemesanan Anda nanti; tiket hanya tersedia setelah pembayaran terverifikasi.' : 'Payment could not be confirmed within 5 minutes. It may still be processing. Refresh this page or check your bookings later; the ticket appears only after payment is verified.',
            'paymentRequestPending' => app()->getLocale() === 'id' ? 'Permintaan pembayaran masih diproses atau status pemesanan sudah berubah. Muat ulang halaman untuk memeriksa status terbaru sebelum mencoba lagi.' : 'A payment request is still processing or the booking status has changed. Refresh the page to check its current status before trying again.',
            'statusCheckFailed' => app()->getLocale() === 'id' ? 'Status pembayaran belum dapat diperbarui. Kami akan mencoba lagi.' : 'Payment status could not be refreshed. We will keep trying.',
        ],
    ];
@endphp
<script type="application/json" id="booking-payment-config">@json($paymentConfig)</script>
<script src="{{ asset('js/booking-payment.js') }}?v={{ filemtime(public_path('js/booking-payment.js')) }}" defer></script>
@endif
@endsection
