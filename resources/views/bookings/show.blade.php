@extends('layouts.app')
@section('title', __('app.booking_title') . ' | Bali Scenic')
@section('body_class', 'page-booking page-booking--show' . ($booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT ? ' page-payment' : '') . (in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_COMPLETED], true) && $booking->hasVerifiedPayment() ? ' page-eticket' : ''))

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
    $methodChangeState = $methodChange['state'] ?? null;
    $methodChangeMessage = match ($methodChangeState) {
        'pending' => __('app.booking_payment_change_pending'),
        'ready' => __('app.booking_payment_change_ready'),
        default => null,
    };
@endphp
<section class="min-h-[calc(100vh-64px)] booking-flow booking-flow--show">
    <div class="container-page box-border {{ $isAwaitingPayment ? 'max-w-[1160px]' : 'max-w-[1200px]' }} px-7 max-[760px]:px-5 max-[520px]:px-4">
        <a href="{{ route('profile.bookings') }}" class="inline-flex min-h-[44px] items-center gap-[5px] text-[var(--flow-forest)] font-sans text-[12px]/[1.4] font-semibold no-underline hover:underline">{{ __('app.booking_back_to_list') }}</a>
        @include('bookings.partials.progress', [
            'currentStep' => $isPaid || $hasEnded ? null : 2,
            'allStepsComplete' => $isPaid,
            'ended' => $hasEnded,
        ])

        <header class="flex {{ $isAwaitingPayment ? 'items-end mb-[30px] max-[760px]:items-start' : 'items-center mb-[34px]' }} justify-between gap-7 max-[760px]:items-start max-[760px]:flex-col max-[760px]:gap-4 max-[760px]:mb-[26px] pb-5 border-b border-[var(--flow-border)]">
            <div class="max-w-[720px]">
                <h1 class="m-0 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[40px]/[46px] max-[760px]:text-[32px]/[37px] font-semibold tracking-[-0.025em]">
                    @if($isPaid)
                        {{ app()->getLocale() === 'id' ? 'Tiket masuk' : 'Entry ticket' }}
                    @elseif($isAwaitingPayment)
                        {{ app()->getLocale() === 'id' ? 'Selesaikan pembayaran' : 'Complete your payment' }}
                    @else
                        {{ app()->getLocale() === 'id' ? 'Detail pemesanan' : 'Booking details' }}
                    @endif
                </h1>
                @unless($isPaid)
                    <p class="max-w-[640px] mt-[10px] mb-0 text-[var(--flow-muted)] text-[15px]/[1.65] max-[520px]:flex max-[520px]:flex-col max-[520px]:items-start max-[520px]:gap-1 max-[520px]:text-[14px]">
                        <span class="max-[520px]:max-w-full max-[520px]:min-w-0 max-[520px]:[overflow-wrap:anywhere]">
                            {{ __('app.booking_code') }}: <strong class="booking-flow__intro-code max-[520px]:text-[var(--flow-deep-forest)] max-[520px]:text-[16px]">{{ $booking->booking_code }}</strong>
                        </span>
                        <span class="max-[520px]:hidden" aria-hidden="true">·</span>
                        <span class="booking-flow__intro-created max-[520px]:max-w-full max-[520px]:min-w-0">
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
                            <h2>{{ __('app.ticket_use_title') }}</h2>
                            <p>{{ __('app.ticket_use_description') }}</p>
                        </div>
                    </div>
                </div>
            </article>

            <div class="eticket-actions" role="group" aria-label="{{ app()->getLocale() === 'id' ? 'Tindakan tiket' : 'Ticket actions' }}">
                <button type="button" class="eticket-action eticket-action--primary" id="download-ticket" aria-describedby="ticket-download-format"
                        data-export-title="{{ app()->getLocale() === 'id' ? 'E-tiket Bali Scenic' : 'Bali Scenic e-ticket' }}"
                        data-download-message="{{ app()->getLocale() === 'id' ? 'Unduhan e-tiket dalam format HTML dimulai.' : 'Your HTML e-ticket is downloading.' }}"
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
            <div class="grid {{ $isAwaitingPayment ? 'grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] max-[900px]:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] gap-[clamp(24px,3.3vw,44px)] max-[900px]:gap-[26px] max-[760px]:gap-[25px]' : 'grid-cols-[minmax(0,1fr)_minmax(290px,360px)] max-[900px]:grid-cols-[minmax(0,1fr)_minmax(270px,320px)] gap-[clamp(36px,7vw,92px)] max-[900px]:gap-[30px]' }} max-[760px]:grid-cols-1 items-start">
                @if($isAwaitingPayment || $paymentUnderReview)
                    <div class="min-w-0">
                        @if($paymentUnderReview)
                            <p class="p-[13px_15px] m-0 mb-[18px] border border-[var(--flow-forest)] rounded-[8px] bg-[var(--flow-beige)] text-[var(--flow-deep-forest)] text-[14px]/[1.55]" role="status">{{ __('app.booking_payment_review_pending') }}</p>
                        @endif
                        @if($isAwaitingPayment)
                            <section class="booking-flow__payment-panel p-[clamp(26px,4vw,38px)] max-[520px]:p-[25px_21px] m-0 rounded-[16px] bg-[var(--flow-deep-forest)] text-[var(--flow-ivory)]" aria-labelledby="payment-panel-title">
                                <div class="mb-4">
                                    <span class="block mb-[7px] text-[var(--flow-ivory)] text-[14px]/[1.45]">{{ app()->getLocale() === 'id' ? 'Jumlah yang dibayar' : 'Amount to pay' }}</span>
                                    <p class="m-0 text-[var(--flow-ivory)] font-[var(--flow-display)] text-[clamp(32px,4vw,42px)]/[1.15] max-[520px]:text-[clamp(30px,9vw,38px)] font-semibold [overflow-wrap:anywhere]">{{ Rupiah::format($booking->total_amount) }}</p>
                                </div>
                                @if($booking->payment_deadline)
                                    @php
                                        $deadline = $booking->payment_deadline->timezone(\App\Support\BaliTime::TIMEZONE);
                                    @endphp
                                    <p class="flex flex-wrap items-baseline justify-between gap-[0.25rem_1rem] m-0 mb-[18px] border-y border-[rgb(251_249_248/0.28)] py-[10px] bg-transparent text-inherit text-[14px]/[1.55]" id="payment-deadline">
                                        <strong class="text-inherit">{{ __('app.booking_payment_deadline') }}</strong>
                                        <time datetime="{{ $deadline->toIso8601String() }}">
                                            {{ $deadline->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA
                                        </time>
                                    </p>
                                @endif
                                <h2 class="m-0 mb-2 text-[var(--flow-ivory)] font-[var(--flow-display)] text-[22px]/[1.3] max-[520px]:text-[20px] font-semibold" id="payment-panel-title">
                                    {{ app()->getLocale() === 'id' ? 'Pembayaran melalui Midtrans Snap' : 'Pay with Midtrans Snap' }}
                                </h2>
                                @if($hasPendingPayment && $methodChangeMessage === null)
                                    <p class="p-[13px_15px] m-0 mb-[18px] border border-[var(--flow-forest)] rounded-[8px] bg-[var(--flow-beige)] text-[var(--flow-deep-forest)] text-[14px]/[1.55]" data-payment-pending-note role="status">
                                        {{ app()->getLocale() === 'id'
                                            ? 'Midtrans mencatat pembayaran ini masih menunggu. Status pemesanan akan diperbarui setelah pembayaran dikonfirmasi.'
                                            : 'Midtrans has marked this payment as pending. Your booking will update after the payment is confirmed.' }}
                                    </p>
                                @endif
                                <p class="max-w-[560px] m-0 mb-[22px] text-[var(--flow-ivory)] text-[15px]/[1.65]">
                                    {{ app()->getLocale() === 'id'
                                        ? 'Pilih metode pembayaran di Midtrans Snap, lalu ikuti petunjuk yang tampil.'
                                        : 'Choose a payment method in Midtrans Snap, then follow the instructions shown there.' }}
                                </p>
                                <button type="button" id="payWithMidtrans" class="bk-submit-btn" data-url="{{ route('bookings.payment.token', $booking->booking_code) }}" aria-busy="false"
                                        @disabled($methodChangeState === 'pending')
                                        @if($booking->payment_deadline) aria-describedby="payment-deadline" @endif>
                                    <span data-payment-cta-label>{{ match ($methodChangeState) {
                                        'pending' => __('app.booking_payment_waiting_closure'),
                                        'ready' => __('app.booking_payment_choose_new_method'),
                                        default => __('app.booking_payment_continue'),
                                    } }}</span>
                                    <span class="payment-loading-indicator" aria-hidden="true" hidden></span>
                                </button>
                                <button type="button" class="payment-method-change" data-payment-method-change aria-busy="false" @if(! isset($methodChange['url']) || $methodChangeState === 'ready') hidden @endif>
                                    {{ $methodChangeState === 'pending' ? __('app.booking_payment_change_check') : __('app.booking_payment_change_method') }}
                                </button>

                                <div class="payment-panel__feedback" aria-live="polite" aria-atomic="true">
                                    <p data-payment-feedback @if($methodChangeMessage === null) hidden @endif>{{ $methodChangeMessage }}</p>
                                </div>
                                <a class="payment-panel__help" data-payment-support href="{{ route('contact') }}#contact-form" @if($methodChangeState !== 'pending') hidden @endif>
                                    {{ __('app.booking_payment_contact_support') }}
                                </a>
                                <p class="flex items-start gap-[9px] max-w-[560px] mt-3 mb-0 text-[#e6eee8] text-[13px]/[1.55]" id="payment-instructions">
                                    {{ __('app.booking_payment_ticket_after_confirmation') }}
                                </p>

                                @if($booking->canBeCancelledByCustomer())
                                    <form method="POST" action="{{ route('bookings.cancel', $booking->booking_code) }}" class="mt-5 pt-5 border-t border-white/15" onsubmit="return confirm('{{ app()->getLocale() === 'id' ? 'Batalkan pemesanan ini?' : 'Cancel this booking?' }}')">
                                        @csrf
                                        <x-button type="submit" variant="cancel-inverse">
                                            {{ __('app.booking_cancel_action') }}
                                        </x-button>
                                    </form>
                                @endif

                            </section>
                        @endif
                    </div>
                @endif

                <aside class="{{ $isAwaitingPayment ? 'p-[clamp(22px,3vw,32px)]' : 'p-6' }} max-[520px]:p-[22px_18px] border border-[var(--flow-border)] rounded-[12px] bg-white" aria-labelledby="payment-summary-title">
                    <h2 class="m-0 {{ $isAwaitingPayment ? 'mb-[22px]' : 'mb-5' }} text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[23px]/[1.3] max-[520px]:text-[20px] font-semibold" id="payment-summary-title">
                        {{ app()->getLocale() === 'id' ? 'Ringkasan pemesanan' : 'Booking summary' }}
                    </h2>
                    @if($booking->destination)
                        @php $orderImage = $booking->destination->cardImageUrl(); @endphp
                        <div class="flex items-center gap-[13px] min-h-[68px]">
                            @if($orderImage)
                                <img src="{{ $orderImage }}" alt="" class="booking-flow__summary-thumb block w-[76px] h-16 flex-none rounded-[7px] object-cover" width="76" height="64">
                            @else
                                <span class="booking-flow__summary-thumb booking-flow__summary-thumb--fallback block w-[76px] h-16 flex-none rounded-[7px] bg-[var(--flow-beige)]" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                <p class="m-0 mb-1 text-[var(--flow-ink)] text-[15px]/[1.4] font-bold [overflow-wrap:anywhere]">{{ $booking->destination->localizedName() }}</p>
                                <p class="m-0 text-[var(--flow-muted)] text-[13px]/[1.45]">{{ $booking->destination->displayLocation('Bali') }}</p>
                            </div>
                        </div>
                    @endif
                    <div class="h-px my-5 bg-[var(--flow-border)]"></div>
                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-[14px] text-[var(--flow-muted)] text-[14px]/[1.5]">
                            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.booking_visit_date') }}</span>
                            <span class="flex-none text-[var(--flow-ink)] font-semibold text-right">{{ $booking->visit_date->locale(app()->getLocale())->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-[14px] text-[var(--flow-muted)] text-[14px]/[1.5]">
                            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.booking_num_tickets') }}</span>
                            <span class="flex-none text-[var(--flow-ink)] font-semibold text-right">{{ $booking->ticket_quantity }}</span>
                        </div>
                        @if($booking->ticket_quantity > 0)
                            <div class="flex justify-between items-start gap-[14px] text-[var(--flow-muted)] text-[14px]/[1.5]">
                                <span class="min-w-0 [overflow-wrap:anywhere]">{{ app()->getLocale() === 'id' ? 'Harga per tiket' : 'Price per ticket' }}</span>
                                <span class="flex-none text-[var(--flow-ink)] font-semibold text-right">{{ Rupiah::format($booking->subtotal_amount / $booking->ticket_quantity) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-start gap-[14px] text-[var(--flow-muted)] text-[14px]/[1.5]">
                            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.booking_subtotal') }}</span>
                            <span class="flex-none text-[var(--flow-ink)] font-semibold text-right">{{ Rupiah::format($booking->subtotal_amount) }}</span>
                        </div>
                        @if((float) $booking->discount_amount > 0)
                            <div class="flex justify-between items-start gap-[14px] text-[var(--flow-muted)] text-[14px]/[1.5]">
                                <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.voucher_discount') }}</span>
                                <span class="flex-none text-[var(--flow-ink)] font-semibold text-right">-{{ Rupiah::format($booking->discount_amount) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-start gap-[14px] text-[var(--flow-ink)] text-[14px]/[1.5] font-bold">
                            <strong>{{ __('app.booking_total') }}</strong>
                            <strong>{{ Rupiah::format($booking->total_amount) }}</strong>
                        </div>
                    </div>
                </aside>

                <section class="{{ $isAwaitingPayment ? 'col-span-full' : '' }} py-6 border-t border-[var(--flow-border)]" aria-labelledby="visitor-details-title">
                    <h2 class="m-0 mb-4 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold" id="visitor-details-title">
                        {{ app()->getLocale() === 'id' ? 'Data pemesan' : 'Booking contact' }}
                    </h2>
                    <div class="grid grid-cols-1 min-[761px]:grid-cols-2 gap-[14px] min-[761px]:gap-[18px_30px]">
                        <div class="min-w-0">
                            <span class="block mb-1 text-[var(--flow-muted)] text-[13px] leading-[1.45]">{{ __('app.booking_booker_name') }}</span>
                            <span class="block text-[var(--flow-ink)] text-[15px] font-semibold leading-[1.5] wrap-anywhere">{{ $booking->customer_name }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="block mb-1 text-[var(--flow-muted)] text-[13px] leading-[1.45]">{{ __('app.booking_email') }}</span>
                            <span class="block text-[var(--flow-ink)] text-[15px] font-semibold leading-[1.5] wrap-anywhere">{{ $booking->email }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="block mb-1 text-[var(--flow-muted)] text-[13px] leading-[1.45]">{{ __('app.booking_phone') }}</span>
                            <span class="block text-[var(--flow-ink)] text-[15px] font-semibold leading-[1.5] wrap-anywhere">{{ $booking->phone }}</span>
                        </div>
                    </div>
                </section>
            </div>
        @endif

        @if($booking->reason)
            <x-alert variant="booking-reason">
                <strong>{{ __('app.booking_note') }}</strong>
                <p>{{ $booking->reason }}</p>
            </x-alert>
        @endif

        @if($booking->paymentAttempts->count() > 0)
            <section class="py-6 border-t border-[var(--flow-border)]" aria-labelledby="payment-history-title">
                <h2 class="m-0 mb-4 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold" id="payment-history-title">{{ __('app.booking_payment_history') }}</h2>
                @foreach($booking->paymentAttempts as $attempt)
                    <div class="flex justify-between items-center gap-3 py-3 border-b border-[var(--flow-border)] last:border-b-0 flex-wrap">
                        <div>
                            <p class="font-sans text-[14px] font-semibold text-[var(--flow-ink)] m-0 mb-[2px]">{{ $attempt->payment_type ?? 'Midtrans Snap' }}</p>
                            <p class="font-sans text-[13px]/[1.5] text-[var(--flow-muted)] m-0 mb-1 [overflow-wrap:anywhere]">
                                {{ app()->getLocale() === 'id' ? 'Dibuat' : 'Created' }}:
                                {{ $attempt->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA
                            </p>
                            @if($attempt->transaction_id)
                                <p class="font-sans text-[13px]/[1.5] text-[var(--flow-muted)] m-0 mb-1 [overflow-wrap:anywhere]">{{ app()->getLocale() === 'id' ? 'Transaksi' : 'Transaction' }}: {{ $attempt->transaction_id }}</p>
                            @endif
                        </div>
                        @include('bookings.partials.payment-attempt-status')
                    </div>
                @endforeach
            </section>
        @endif

        @if($booking->canReview() || $booking->review)
            <section class="py-6 border-t border-[var(--flow-border)]" aria-labelledby="review-title">
                @if($booking->canReview())
                    <h2 class="m-0 mb-4 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold" id="review-title">{{ __('app.booking_share_experience') }}</h2>
                    <p class="m-0 mb-4 text-[var(--flow-muted)] text-[14px]/[1.6]">{{ __('app.booking_completed_text') }}</p>
                    <x-button :href="route('reviews.create', ['booking_code' => $booking->booking_code])" variant="checkout-review">
                        {{ $booking->review ? __('review.edit_resubmit') : __('app.booking_write_review') }}
                    </x-button>
                @else
                    <h2 class="m-0 mb-4 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold" id="review-title">{{ __('app.booking_your_review') }}</h2>
                    <div class="flex gap-[5px] mb-[10px] text-[#795d19]" aria-label="{{ $booking->review->rating }} {{ app()->getLocale() === 'id' ? 'bintang' : 'stars' }}">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star" aria-hidden="true" style="color:{{ $i <= $booking->review->rating ? '#795d19' : '#767b75' }};"></i>
                        @endfor
                    </div>
                    <p class="m-0 mb-4 text-[var(--flow-muted)] text-[14px]/[1.6]">{{ $booking->review->comment ?? '' }}</p>
                    <p class="m-0 mb-4 text-[var(--flow-muted)] text-[14px]/[1.6]">
                        {{ __('app.booking_review_status') }}:
                        {{ __('review.'.($booking->review->moderationState() === 'unpublished'
                            ? 'unpublished_status' : $booking->review->moderationState())) }}
                    </p>
                @endif
            </section>
        @endif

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
        'bookingStatusUrl' => route('bookings.status', ['code' => $booking->booking_code, 'payment_method' => 1]),
        'methodChange' => $methodChange ?? null,
        'snapLanguage' => app()->getLocale() === 'id' ? 'id' : 'en',
        'terminalMessages' => [
            \App\Models\Booking::STATUS_EXPIRED => __('app.booking_expired_notice'),
            \App\Models\Booking::STATUS_CANCELLED => __('app.booking_cancelled_notif_title'),
        ],
        'messages' => [
            'verified' => __('app.booking_payment_verified_notif_title'),
            'underReview' => __('app.booking_payment_review_pending'),
            'changeMethod' => __('app.booking_payment_change_method'),
            'continuePayment' => __('app.booking_payment_continue'),
            'waitingClosure' => __('app.booking_payment_waiting_closure'),
            'chooseNewMethod' => __('app.booking_payment_choose_new_method'),
            'changeConfirm' => __('app.booking_payment_change_confirm'),
            'changeCheck' => __('app.booking_payment_change_check'),
            'changeCheckingBtn' => __('app.booking_payment_change_checking_btn'),
            'changeChecking' => __('app.booking_payment_change_checking'),
            'changePending' => __('app.booking_payment_change_pending'),
            'changeReady' => __('app.booking_payment_change_ready'),
            'changeUnavailable' => __('app.booking_payment_change_unavailable'),
            'changeRateLimited' => __('app.booking_payment_change_rate_limited'),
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
