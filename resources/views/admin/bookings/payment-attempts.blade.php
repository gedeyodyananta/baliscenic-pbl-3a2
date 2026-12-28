@php
    use App\Models\PaymentAttempt;
    use App\Support\BaliTime;
    use App\Support\Rupiah;

    $paymentTime = fn ($time) => $time
        ? $time->timezone(BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y, H:i').' WITA'
        : 'Belum tercatat';
    $statusBadge = fn ($status) => match ($status) {
        'paid' => 'adm-badge-paid',
        'pending' => 'adm-badge-pending',
        default => 'adm-badge-cancelled',
    };
@endphp

<section class="adm-card" aria-labelledby="booking-payment-title">
    <div class="adm-card-head"><h3 id="booking-payment-title">Riwayat pembayaran Midtrans</h3></div>
    <div class="adm-card-body padded">
        @forelse($booking->paymentAttempts as $attempt)
            @php
                $otherTransactions = $attempt->transactions->where('transaction_id', '!=', $attempt->transaction_id);
                $staleSession = $attempt->status === 'pending' && $attempt->snap_token === null
                    && $attempt->created_at->lt(now()->subHours(24));
                $primaryIssue = $attempt->reconciliation_issue
                    ?? $attempt->transactions->firstWhere('transaction_id', $attempt->transaction_id)?->reconciliation_issue;
                $needsReview = $primaryIssue !== null
                    || $attempt->transactions->contains(fn ($transaction) => $transaction->reconciliation_issue !== null)
                    || $staleSession;
                $canVerify = $attempt->status === 'pending' || $attempt->reconciliation_issue !== null;
                $canCheckClosure = $attempt->status === 'pending' && $attempt->closed_at === null
                    && ($attempt->reconciliation_issue !== null
                        || $booking->payment_cancel_requested_at !== null
                        || $booking->payment_deadline?->lte(now()));
            @endphp
            <article class="bk-attempt" id="payment-attempt-{{ $attempt->id }}" aria-labelledby="payment-order-{{ $attempt->id }}">
                <h4 id="payment-order-{{ $attempt->id }}">Pesanan Midtrans {{ $attempt->order_id }}</h4>
                <div class="bk-attempt-badges">
                    <span class="adm-badge {{ $statusBadge($attempt->status) }}">
                        Tercatat di Bali Scenic · {{ PaymentAttempt::adminStatusLabel($attempt->status) }}
                    </span>
                    @if($needsReview)
                        <span class="adm-badge adm-badge-pending">Perlu rekonsiliasi</span>
                    @endif
                </div>
                @if($primaryIssue || $staleSession)
                    <p class="bk-attempt-issue">{{ __('app.booking_payment_reconciliation.'.($primaryIssue ?? 'tokenless_unresolved')) }}</p>
                @endif
                @foreach($otherTransactions->whereNotNull('reconciliation_issue') as $transaction)
                    <p class="bk-attempt-issue"><strong>{{ $transaction->transaction_id }}</strong><br>
                        {{ __('app.booking_payment_reconciliation.'.$transaction->reconciliation_issue) }}</p>
                @endforeach
                <dl class="bk-attempt-data">
                    <div><dt>Status dari Midtrans</dt><dd>{{ PaymentAttempt::adminStatusLabel($attempt->transaction_status) }}</dd></div>
                    <div><dt>Nominal pembayaran</dt><dd>{{ Rupiah::format($attempt->gross_amount) }}</dd></div>
                    <div><dt>ID transaksi</dt><dd>{{ $attempt->transaction_id ?? 'Belum tercatat' }}</dd></div>
                    <div><dt>Metode pembayaran</dt><dd>{{ PaymentAttempt::adminPaymentMethodLabel($attempt->payment_type) }}</dd></div>
                    <div><dt>Waktu dana diterima</dt><dd>{{ $paymentTime($attempt->settlement_time) }}</dd></div>
                    <div><dt>Terakhir diperiksa</dt><dd>{{ $paymentTime($attempt->notified_at) }}</dd></div>
                    @if($attempt->closed_at)
                        <div><dt>Percobaan ditutup pada</dt><dd>{{ $paymentTime($attempt->closed_at) }}</dd></div>
                    @endif
                </dl>
                <details class="bk-attempt-history">
                    <summary>Rincian nominal</summary>
                    <dl class="bk-attempt-data">
                        <div><dt>Subtotal</dt><dd>{{ Rupiah::format($attempt->subtotal_amount ?? 0) }}</dd></div>
                        <div><dt>Potongan voucher</dt><dd>{{ Rupiah::format($attempt->discount_amount ?? 0) }}</dd></div>
                        <div><dt>Bagian destinasi</dt><dd>{{ Rupiah::format($attempt->destination_revenue_amount ?? 0) }}</dd></div>
                        <div><dt>Komisi Bali Scenic</dt><dd>{{ Rupiah::format($attempt->commission_amount ?? 0) }}</dd></div>
                    </dl>
                </details>
                @if($otherTransactions->isNotEmpty())
                    <details class="bk-attempt-history">
                        <summary>Transaksi lain ({{ $otherTransactions->count() }})</summary>
                        <ul>
                            @foreach($otherTransactions as $transaction)
                                <li><strong>{{ $transaction->transaction_id }}</strong><br>
                                    {{ PaymentAttempt::adminStatusLabel($transaction->provider_status) }}
                                    · {{ PaymentAttempt::adminPaymentMethodLabel($transaction->payment_type) }}
                                    · {{ $paymentTime($transaction->settlement_time) }}
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                @if($canVerify)
                    <div class="bk-attempt-actions">
                        <form method="POST" action="{{ route('admin.bookings.attempts.verify', [$booking->id, $attempt->id]) }}" data-payment-check>
                            @csrf
                            <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Verifikasi melalui Midtrans</button>
                        </form>
                        @if($canCheckClosure)
                            <form method="POST" action="{{ route('admin.bookings.attempts.resolve', [$booking->id, $attempt->id]) }}" data-payment-check
                                  onsubmit="admConfirmSubmit(event, 'Periksa status penutupan di Midtrans? Jika pemesanan telah dibatalkan, kedaluwarsa, atau melewati batas pembayaran, pemeriksaan ini dapat menutup instruksi pembayaran yang masih aktif.', 'Lanjutkan pemeriksaan')">
                                @csrf
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">Periksa penutupan pembayaran</button>
                            </form>
                        @endif
                    </div>
                    <p class="adm-field-help">Verifikasi mengambil status terbaru dari Midtrans dan dapat memperbarui pemesanan jika pembayaran terkonfirmasi.</p>
                    <p class="adm-field-help" role="status" data-payment-progress></p>
                @endif
            </article>
        @empty
            <p>Belum ada percobaan pembayaran untuk pemesanan ini.</p>
        @endforelse
    </div>
</section>

@push('scripts')
<script>
    document.querySelectorAll('.bk-attempt-actions').forEach((actions) => {
        const buttons = actions.querySelectorAll('[data-payment-check] button');
        const progress = actions.closest('.bk-attempt').querySelector('[data-payment-progress]');
        let pending = false;
        actions.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            if (pending) {
                event.preventDefault();
                return;
            }
            pending = true;
            buttons.forEach((button) => button.disabled = true);
            progress.textContent = 'Sedang menghubungi Midtrans…';
        });
        window.addEventListener('pageshow', () => {
            pending = false;
            buttons.forEach((button) => button.disabled = false);
            progress.textContent = '';
        });
    });
</script>
@endpush
