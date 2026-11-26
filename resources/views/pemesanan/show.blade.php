@extends('layouts.app')
@section('title', __('app.booking_title') . ' ' . $pemesanan->kode_booking . ' — Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
@php
    use App\Models\Pemesanan;
    // Payment step covers waiting and verified payment states.
    $isPaid      = in_array($pemesanan->status, [Pemesanan::STATUS_DIBAYAR, Pemesanan::STATUS_SELESAI])
        && $pemesanan->hasVerifiedPayment();
    $isPaymentStep = in_array($pemesanan->status, [
        Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
        Pemesanan::STATUS_MENUNGGU_VERIFIKASI,
        Pemesanan::STATUS_DIBAYAR,
        Pemesanan::STATUS_SELESAI,
    ]);
    $step2Active = $isPaymentStep;
    $step2Done   = $isPaid;   // show checkmark only once fully paid
    $step3Active = $isPaid;
@endphp
<section class="usr-section" style="padding-top:40px;">
<div class="container-page">

    {{-- Error flash only — success is handled by the shared layout --}}
    @if(session('error'))
        <div class="bk-flash bk-flash--error">
            <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Full-width 3-step stepper ── --}}
    <div class="bk-stepper-fw">
        {{-- Step 1: Booking (always done) --}}
        <div class="bk-step-fw bk-step-fw--done">
            <div class="bk-step-fw-circle">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
            </div>
            <span class="bk-step-fw-label">
                {{ app()->getLocale() === 'id' ? '1. Pemesanan' : '1. Booking' }}
            </span>
        </div>

        <div class="bk-step-fw-line {{ $step2Active ? 'bk-step-fw-line--done' : '' }}"></div>

        {{-- Step 2: Payment --}}
        <div class="bk-step-fw {{ $step2Active ? ($step2Done ? 'bk-step-fw--done' : 'bk-step-fw--active') : '' }}">
            <div class="bk-step-fw-circle">
                @if($step2Done)
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                @else
                    2
                @endif
            </div>
            <span class="bk-step-fw-label">
                {{ app()->getLocale() === 'id' ? '2. Pembayaran' : '2. Payment' }}
            </span>
        </div>

        <div class="bk-step-fw-line {{ $step3Active ? 'bk-step-fw-line--done' : '' }}"></div>

        {{-- Step 3: E-Ticket --}}
        <div class="bk-step-fw {{ $step3Active ? 'bk-step-fw--active' : '' }}">
            <div class="bk-step-fw-circle">3</div>
            <span class="bk-step-fw-label">3. E-Ticket</span>
        </div>
    </div>

    {{-- ── Page header ── --}}
    <div class="bk-show-header">
        <div>
            <p class="bk-show-meta" style="margin-bottom:4px;">{{ __('app.booking_title') }}</p>
            <h1 class="bk-show-code">{{ $pemesanan->kode_booking }}</h1>
            <p class="bk-show-meta">{{ __('app.booking_created') }}: {{ $pemesanan->created_at->format('d M Y, H:i') }} WITA</p>
        </div>
        <span class="bk-status-pill"
              style="background:{{ Pemesanan::statusBg($pemesanan->status) }};
                     color:{{ Pemesanan::statusColor($pemesanan->status) }};">
            {{ Pemesanan::statusLabel($pemesanan->status) }}
        </span>
    </div>

    {{-- ══════════════════════════════════════════════════════
         E-TICKET — only for paid/completed bookings
    ══════════════════════════════════════════════════════ --}}
    @if($isPaid)
    <div class="bk-eticket">
        {{-- Header strip --}}
        <div class="bk-eticket-header">
            <div>
                <span class="bk-eticket-brand">BALI SCENIC</span>
                <span class="bk-eticket-brand-sep">·</span>
                <span class="bk-eticket-brand-sub">
                    {{ app()->getLocale() === 'id' ? 'TIKET MASUK RESMI' : 'OFFICIAL ENTRY PASS' }}
                </span>
            </div>
            <span class="bk-eticket-confirmed-badge">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                {{ app()->getLocale() === 'id' ? 'TERKONFIRMASI / DIBAYAR' : 'CONFIRMED / PAID' }}
            </span>
        </div>

        {{-- Main ticket body --}}
        <div class="bk-eticket-body">
            {{-- Destination + photo --}}
            <div class="bk-eticket-dest-row">
                @php $fotoEt = $pemesanan->destinasi?->foto->first(); @endphp
                @if($fotoEt)
                    <img src="{{ $fotoEt->url }}"
                         alt="{{ $pemesanan->destinasi->nama_destinasi }}"
                         class="bk-eticket-thumb">
                @endif
                <div>
                    <p class="bk-eticket-dest-name">
                        {{ $pemesanan->destinasi?->nama_destinasi ?? '—' }}
                    </p>
                    <p class="bk-eticket-dest-loc">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        {{ $pemesanan->destinasi?->lokasi ?? 'Bali' }}, Indonesia
                    </p>
                </div>
            </div>

            {{-- Details grid --}}
            <div class="bk-eticket-grid">
                <div class="bk-eticket-cell">
                    <span class="bk-eticket-cell-label">
                        {{ app()->getLocale() === 'id' ? 'TANGGAL KUNJUNGAN' : 'VISIT DATE' }}
                    </span>
                    <span class="bk-eticket-cell-value">
                        {{ $pemesanan->tanggal_kunjungan->translatedFormat('d F Y') }}
                    </span>
                </div>
                <div class="bk-eticket-cell">
                    <span class="bk-eticket-cell-label">
                        {{ app()->getLocale() === 'id' ? 'NAMA PEMESAN' : 'VISITOR NAME' }}
                    </span>
                    <span class="bk-eticket-cell-value">{{ $pemesanan->nama_pemesan }}</span>
                </div>
                <div class="bk-eticket-cell">
                    <span class="bk-eticket-cell-label">
                        {{ app()->getLocale() === 'id' ? 'JUMLAH TIKET' : 'TICKETS' }}
                    </span>
                    <span class="bk-eticket-cell-value">{{ $pemesanan->jumlah_tiket }}</span>
                </div>
                <div class="bk-eticket-cell">
                    <span class="bk-eticket-cell-label">
                        {{ app()->getLocale() === 'id' ? 'TOTAL PEMBAYARAN' : 'TOTAL PAID' }}
                    </span>
                    <span class="bk-eticket-cell-value">
                        Rp {{ number_format($pemesanan->total_pembayaran, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- Perforation divider --}}
            <div class="bk-eticket-perf"></div>

            {{-- Booking code at bottom --}}
            <div class="bk-eticket-code-row">
                <div>
                    <span class="bk-eticket-cell-label">
                        {{ app()->getLocale() === 'id' ? 'KODE BOOKING' : 'BOOKING CODE' }}
                    </span>
                    <span class="bk-eticket-code">{{ $pemesanan->kode_booking }}</span>
                </div>
                <div class="bk-eticket-verify-note">
                    <i class="fa-solid fa-shield-check" aria-hidden="true"></i>
                    <span>
                        {{ app()->getLocale() === 'id'
                            ? 'Tunjukkan tiket ini kepada petugas di pintu masuk'
                            : 'Show this ticket to staff at the entrance' }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════
         Main 2-column layout
    ══════════════════════════════════════════════════════ --}}
    <div class="bk-show-layout">

        {{-- LEFT column --}}
        <div class="bk-show-main">

            {{-- Booking detail card --}}
            <div class="bk-card">
                <h2 class="bk-card-title">{{ __('app.booking_detail') }}</h2>

                @if($pemesanan->destinasi)
                <div class="bk-dest-preview" style="margin-bottom:20px;">
                    @php $foto = $pemesanan->destinasi->foto->first(); @endphp
                    @if($foto)
                        <img src="{{ $foto->url }}"
                             alt="{{ $pemesanan->destinasi->nama_destinasi }}"
                             class="bk-dest-preview-img">
                    @endif
                    <div>
                        <p class="bk-dest-preview-name">{{ $pemesanan->destinasi->nama_destinasi }}</p>
                        <p class="bk-dest-preview-loc">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            {{ $pemesanan->destinasi->lokasi ?? 'Bali' }}, Indonesia
                        </p>
                    </div>
                </div>
                @endif

                <div class="bk-detail-grid">
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_booker_name') }}</span>
                        <span class="bk-detail-value">{{ $pemesanan->nama_pemesan }}</span>
                    </div>
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_email') }}</span>
                        <span class="bk-detail-value" style="word-break:break-all;">{{ $pemesanan->email }}</span>
                    </div>
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_phone') }}</span>
                        <span class="bk-detail-value">{{ $pemesanan->no_telepon }}</span>
                    </div>
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_visit_date') }}</span>
                        <span class="bk-detail-value" style="font-weight:700;">
                            {{ $pemesanan->tanggal_kunjungan->format('d M Y') }}
                        </span>
                    </div>
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_num_tickets') }}</span>
                        <span class="bk-detail-value">{{ $pemesanan->jumlah_tiket }}</span>
                    </div>
                    <div class="bk-detail-item">
                        <span class="bk-detail-label">{{ __('app.booking_total') }}</span>
                        <span class="bk-detail-value" style="font-size:18px;font-weight:700;color:var(--bs-primary);">
                            Rp {{ number_format($pemesanan->total_pembayaran, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if($pemesanan->alasan)
                    <div class="bk-reason-box">
                        <strong>{{ __('app.booking_note') }}:</strong>
                        <p>{{ $pemesanan->alasan }}</p>
                    </div>
                @endif
            </div>

            {{-- Payment deadline banner --}}
            @if($pemesanan->status === Pemesanan::STATUS_MENUNGGU_PEMBAYARAN && $pemesanan->batas_waktu_pembayaran)
            <div class="bk-deadline-banner">
                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                <div>
                    <strong>{{ __('app.booking_payment_deadline') }}:</strong>
                    {{ $pemesanan->batas_waktu_pembayaran->format('d M Y, H:i') }} WITA
                </div>
            </div>
            @endif

            {{-- Midtrans Snap payment --}}
            @if($pemesanan->status === Pemesanan::STATUS_MENUNGGU_PEMBAYARAN)
            <div class="bk-card">
                <h2 class="bk-card-title">{{ app()->getLocale() === 'id' ? 'Pembayaran Aman' : 'Secure Payment' }}</h2>
                <p class="bk-section-lead">
                    {{ app()->getLocale() === 'id'
                        ? 'Lanjutkan ke Midtrans Snap untuk memilih metode pembayaran.'
                        : 'Continue to Midtrans Snap to choose a payment method.' }}
                </p>
                <button type="button" id="payWithMidtrans" class="bk-submit-btn"
                        data-url="{{ route('pemesanan.payment.token', $pemesanan->kode_booking) }}">
                    {{ app()->getLocale() === 'id' ? 'Bayar Sekarang' : 'Pay Now' }}
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </div>
            @endif

            {{-- Payment history --}}
            @if($pemesanan->paymentAttempts->count() > 0)
            <div class="bk-card">
                <h2 class="bk-card-title">{{ __('app.booking_payment_history') }}</h2>
                @foreach($pemesanan->paymentAttempts as $attempt)
                <div class="bk-payment-row">
                    <div class="bk-payment-row-info">
                        <p class="bk-payment-method">{{ $attempt->payment_type ?? 'Midtrans Snap' }}</p>
                        <p class="bk-payment-date">
                            {{ app()->getLocale() === 'id' ? 'Dibuat' : 'Created' }}:
                            {{ $attempt->created_at->format('d M Y, H:i') }}
                        </p>
                        @if($attempt->transaction_id)
                            <p class="bk-payment-reason">Transaction: {{ $attempt->transaction_id }}</p>
                        @endif
                    </div>
                    <span class="bk-payment-status"
                          style="background:{{ $attempt->status === 'paid' ? '#d1fae5' : '#fef3cd' }};
                                 color:{{ $attempt->status === 'paid' ? '#065f46' : '#92400e' }};">
                        {{ ucfirst($attempt->transaction_status ?? $attempt->status) }}
                    </span>
                </div>
                @endforeach
            </div>
            @endif

            {{-- Review --}}
            @if($pemesanan->bolehUlasan())
            <div class="bk-card" style="border-left:4px solid var(--bs-secondary,#C59B27);">
                <h2 class="bk-card-title">{{ __('app.booking_share_experience') }}</h2>
                <p style="font-size:13px;color:var(--bs-charcoal-muted);margin-bottom:16px;">
                    {{ __('app.booking_completed_text') }}
                </p>
                <a href="{{ route('ulasan.create', ['kode_booking' => $pemesanan->kode_booking]) }}"
                   class="bk-submit-btn"
                   style="display:inline-flex;text-decoration:none;">
                    {{ __('app.booking_write_review') }}
                </a>
            </div>
            @elseif($pemesanan->ulasan)
            <div class="bk-card" style="border-left:4px solid #22c55e;">
                <h2 class="bk-card-title">{{ __('app.booking_your_review') }}</h2>
                <div style="display:flex;gap:3px;margin-bottom:8px;">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="fa-solid fa-star"
                           style="font-size:14px;color:{{ $i <= $pemesanan->ulasan->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                    @endfor
                </div>
                <p style="font-size:14px;color:var(--bs-charcoal);margin-bottom:6px;">
                    {{ $pemesanan->ulasan->komentar ?? '—' }}
                </p>
                <small style="font-size:12px;color:var(--bs-charcoal-muted);">
                    {{ __('app.booking_review_status') }}:
                    {{ $pemesanan->ulasan->status_moderasi === 'disetujui'
                        ? __('app.booking_review_approved')
                        : __('app.booking_review_waiting') }}
                </small>
            </div>
            @endif

        </div>{{-- /.bk-show-main --}}

        {{-- RIGHT sidebar summary --}}
        <aside class="bk-show-side">
            <div class="bk-summary-card">
                <h2 class="bk-card-title">
                    {{ app()->getLocale() === 'id' ? 'Ringkasan' : 'Summary' }}
                </h2>

                <div class="bk-summary-rows">
                    <div class="bk-summary-row">
                        <span>{{ __('app.booking_num_tickets') }}</span>
                        <span>{{ $pemesanan->jumlah_tiket }}</span>
                    </div>
                    @if($pemesanan->destinasi)
                    <div class="bk-summary-row">
                        <span>{{ app()->getLocale() === 'id' ? 'Harga/tiket' : 'Price/ticket' }}</span>
                        <span>{{ $pemesanan->destinasi->harga_format }}</span>
                    </div>
                    @endif
                </div>

                <div class="bk-summary-divider"></div>

                <div class="bk-summary-total">
                    <span>Total</span>
                    <span>Rp {{ number_format($pemesanan->total_pembayaran, 0, ',', '.') }}</span>
                </div>
            </div>
        </aside>

    </div>{{-- /.bk-show-layout --}}

    <a href="{{ route('profile.pemesanan') }}" class="bk-back-link">
        {{ __('app.booking_back_to_list') }}
    </a>

</div>
</section>
@endsection

@section('scripts')
@if($pemesanan->status === \App\Models\Pemesanan::STATUS_MENUNGGU_PEMBAYARAN)
<script src="{{ config('midtrans.is_production')
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
const bookingUrl = @json(route('pemesanan.show', $pemesanan->kode_booking));
const bookingStatusUrl = @json(route('pemesanan.status', $pemesanan->kode_booking));
const waitingPaymentStatus = @json(\App\Models\Pemesanan::STATUS_MENUNGGU_PEMBAYARAN);

const bookingStatusPoll = window.setInterval(async function () {
    try {
        const response = await fetch(bookingStatusUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            cache: 'no-store'
        });

        if (!response.ok) {
            window.clearInterval(bookingStatusPoll);
            console.error('Booking status check failed.', response.status);
            return;
        }

        const data = await response.json();
        if (data.status !== waitingPaymentStatus) {
            window.clearInterval(bookingStatusPoll);
            window.location.reload();
        }
    } catch (error) {
        console.error('Booking status check failed.', error);
    }
}, 4000);

document.getElementById('payWithMidtrans')?.addEventListener('click', async function () {
    const button = this;
    button.disabled = true;
    try {
        const response = await fetch(button.dataset.url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const data = await response.json();
        if (!response.ok || !data.snap_token) {
            throw new Error(data.message || 'Payment could not be started.');
        }
        window.snap.pay(data.snap_token, {
            language: 'id',
            onSuccess: function () { window.location.href = bookingUrl; },
            onPending: function () { window.location.href = bookingUrl; },
            onError: function () { window.location.reload(); },
            onClose: function () { button.disabled = false; }
        });
    } catch (error) {
        alert(error.message);
        button.disabled = false;
    }
});
</script>
@endif
@endsection
