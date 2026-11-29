@extends('layouts.app')
@section('title', 'Pemesanan Saya')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-bookings-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'booking'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>Pemesanan Saya</h2>
                </div>

                @if(session('success'))
                    <div class="alert alert-success" style="margin:0 0 16px;">{{ session('success') }}</div>
                @endif

                @if($bookings->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-calendar-xmark"></i>
                        <h3>Belum ada pemesanan</h3>
                        <p>Pemesanan kamu akan muncul di sini setelah kamu memesan tiket destinasi.</p>
                        <a href="{{ route('destinations.index') }}" class="btn btn-gold usr-bookings-cta">Jelajahi Destinasi</a>
                    </div>
                @else
                    <div class="usr-bookings-list">
                        @foreach($bookings as $booking)
                        <div class="usr-booking-item" style="padding:20px;border:1px solid var(--border-color);border-radius:12px;margin-bottom:12px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                                <div>
                                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                                        <strong style="font-size:13px;letter-spacing:0.5px;">{{ $booking->booking_code }}</strong>
                                        <span style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:12px;
                                            background:{{ match($booking->status) {
                                                'awaiting_payment','awaiting_verification' => '#fef3cd',
                                                'paid','completed' => '#d1fae5',
                                                'expired','cancelled' => '#fee2e2',
                                                default => '#f3f4f6'
                                            } }};
                                            color:{{ match($booking->status) {
                                                'awaiting_payment','awaiting_verification' => '#92400e',
                                                'paid','completed' => '#065f46',
                                                'expired','cancelled' => '#991b1b',
                                                default => '#374151'
                                            } }};">
                                            {{ \App\Models\Booking::statusLabel($booking->status) }}
                                        </span>
                                    </div>
                                    <p style="margin:0 0 2px;font-size:14px;font-weight:600;">{{ $booking->destination?->name ?? 'Destinasi' }}</p>
                                    <p style="margin:0;font-size:12px;color:var(--gray-dark);">
                                        <i class="fa-solid fa-calendar usr-booking-meta-icon"></i>{{ $booking->visit_date->format('d M Y') }}
                                        &nbsp;·&nbsp;
                                        <i class="fa-solid fa-ticket usr-booking-meta-icon"></i>{{ $booking->ticket_quantity }} tiket
                                        &nbsp;·&nbsp;
                                        <strong>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                                    </p>
                                </div>
                                <a href="{{ route('bookings.show', $booking->booking_code) }}" class="btn btn-outline usr-bookings-detail" style="font-size:12px;padding:6px 16px;white-space:nowrap;">Detail</a>
                            </div>

                            @if($booking->payment_deadline && $booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
                                <div style="margin-top:10px;padding:8px 12px;background:#fef3cd;border-radius:6px;font-size:12px;color:#92400e;">
                                    ⏰ Bayar sebelum: {{ $booking->payment_deadline->format('d M Y H:i') }}
                                </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    <div style="padding:16px 0;">{{ $bookings->links() }}</div>
                @endif
            </div>
        </main>
    </div>
</section>
@endsection
