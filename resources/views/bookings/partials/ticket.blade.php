@php
    use App\Support\Rupiah;
@endphp
<article class="bk-eticket booking-flow__ticket" aria-labelledby="ticket-heading">
    <header class="bk-eticket-header">
        <div class="bk-eticket-branding">
            @if(isset($ticketLogoUrl))
                <img src="{{ $ticketLogoUrl }}" alt="Bali Scenic" class="bk-eticket-brand" width="210" height="99">
            @else
                <x-brand-logo variant="dark" class="bk-eticket-brand" width="210" height="99" />
            @endif
            <span class="bk-eticket-brand-sub" id="ticket-heading">
                {{ app()->getLocale() === 'id' ? 'Tiket masuk resmi' : 'Official entry pass' }}
            </span>
        </div>
        <span class="bk-eticket-confirmed-badge" id="payment-status" role="status">
            <i data-lucide="circle-check" aria-hidden="true"></i>
            {{ app()->getLocale() === 'id' ? 'Pembayaran terverifikasi' : 'Payment verified' }}
        </span>
    </header>

    <div class="bk-eticket-body">
        <div class="bk-eticket-dest-row">
            @if($ticketPhotoUrl)
                <img src="{{ $ticketPhotoUrl }}" alt="{{ $booking->destination->localizedName() }}" class="bk-eticket-thumb" width="160" height="120">
            @endif
            <div>
                <span class="bk-eticket-dest-label">{{ app()->getLocale() === 'id' ? 'Destinasi' : 'Destination' }}</span>
                <p class="bk-eticket-dest-name">
                    {{ $booking->destination?->localizedName() ?? (app()->getLocale() === 'id' ? 'Destinasi' : 'Destination') }}
                </p>
                <p class="bk-eticket-dest-loc">
                    <i data-lucide="map-pin" aria-hidden="true"></i>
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
