@extends('layouts.admin')
@section('title', 'Pemesanan ' . $booking->booking_code)
@section('page_title', 'Detail Pemesanan')

@section('top_actions')
    <a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline adm-btn-sm" data-form-back>
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke pemesanan
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Pemesanan <strong>{{ $booking->booking_code }}</strong>: data pelanggan, jadwal kunjungan, riwayat pembayaran Midtrans, dan status pemesanan.</p>
    </div>
</div>

<div class="adm-grid-2" style="gap:20px;">
    {{-- Left Column: Customer & Trip Info --}}
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="adm-card">
            <div class="adm-card-head"><h3>Informasi pelanggan</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Kode pemesanan:</strong> {{ $booking->booking_code }}</p>
                <p><strong>Nama:</strong> {{ $booking->customer_name }}</p>
                <p><strong>Email:</strong> <a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a></p>
                <p><strong>Telepon:</strong> {{ $booking->phone ?? '-' }}</p>
                <p><strong>Alamat:</strong> {{ $booking->address ?? '-' }}</p>
                <p style="margin-bottom:0;"><strong>Akun:</strong> {{ $booking->user?->name ?? '-' }}</p>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Detail kunjungan</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Destinasi:</strong> {{ $booking->destination?->name ?? '-' }}</p>
                <p><strong>Tanggal kunjungan:</strong> {{ $booking->visit_date->locale('id')->translatedFormat('d M Y') }}</p>
                <p><strong>Jumlah tiket:</strong> {{ $booking->ticket_quantity }}</p>
                <p><strong>Subtotal:</strong> Rp {{ number_format($booking->subtotal_amount, 0, ',', '.') }}</p>
                <p><strong>Potongan voucher:</strong> Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}@if($booking->voucher) ({{ $booking->voucher->code }})@endif</p>
                <p><strong>Pendapatan destinasi (90% dari subtotal):</strong> Rp {{ number_format($booking->destination_revenue_amount, 0, ',', '.') }}</p>
                <p><strong>Komisi Bali Scenic:</strong> Rp {{ number_format($booking->commission_amount, 0, ',', '.') }}</p>
                <p><strong>Total pembayaran:</strong> <strong style="color:var(--adm-primary);font-size:16px;">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></p>
                <p><strong>Batas waktu pembayaran:</strong> {{ $booking->payment_deadline?->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}</p>
                @if($booking->refund_issued)
                    <p><strong>Status pengembalian dana:</strong> <span style="color:#065f46;font-weight:600;">Sudah diproses</span>@if($booking->refunded_at) ({{ $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y H:i') }})@endif</p>
                @endif
                @if($booking->reason)
                    <p style="margin-bottom:0;"><strong>Alasan / catatan:</strong> {{ $booking->reason }}</p>
                @endif
            </div>
        </div>

        {{-- Payment Attempts --}}
        @if($booking->paymentAttempts->count())
        <div class="adm-card">
            <div class="adm-card-head"><h3>Riwayat percobaan pembayaran</h3></div>
            <div class="adm-card-body padded">
                @foreach($booking->paymentAttempts as $attempt)
                <div style="padding:14px;border:1px solid var(--adm-border);border-radius:8px;margin-bottom:12px;">
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Kode pemesanan:</strong> {{ $booking->booking_code }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>ID pesanan:</strong> {{ $attempt->order_id }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>ID transaksi:</strong> {{ $attempt->transaction_id ?? '-' }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Metode pembayaran:</strong> {{ \App\Models\PaymentAttempt::adminPaymentMethodLabel($attempt->payment_type) }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Jumlah:</strong> Rp {{ number_format($attempt->gross_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Potongan:</strong> Rp {{ number_format($attempt->discount_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Pendapatan destinasi:</strong> Rp {{ number_format($attempt->destination_revenue_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Komisi:</strong> Rp {{ number_format($attempt->commission_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Status:</strong> {{ \App\Models\PaymentAttempt::adminStatusLabel($attempt->transaction_status ?? $attempt->status) }}</p>
                    @if($attempt->reconciliation_issue)
                        <p><strong>{{ __('app.booking_payment_reconciliation.label') }}</strong> {{ __('app.booking_payment_reconciliation.'.$attempt->reconciliation_issue) }}</p>
                    @endif
                    @foreach($attempt->transactions as $transaction)
                        @if($transaction->transaction_id !== $attempt->transaction_id && $transaction->reconciliation_issue)
                            <p><strong>{{ __('app.booking_payment_reconciliation.label') }}</strong> {{ $transaction->transaction_id }}. {{ __('app.booking_payment_reconciliation.'.$transaction->reconciliation_issue) }}</p>
                        @endif
                    @endforeach
                    <p style="margin:0;font-size:13px;"><strong>Waktu pembayaran:</strong> {{ $attempt->settlement_time?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}</p>
                    @if($attempt->status === 'pending' || $attempt->reconciliation_issue !== null)
                        @php
                            $canCheckClosure = $attempt->status === 'pending' && $attempt->closed_at === null
                                && ($attempt->reconciliation_issue !== null
                                    || $booking->payment_cancel_requested_at !== null
                                    || $booking->payment_deadline?->lte(now()));
                        @endphp
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                            <form method="POST" action="{{ route('admin.bookings.attempts.verify', [$booking->id, $attempt->id]) }}">
                                @csrf
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Verifikasi melalui Midtrans</button>
                            </form>
                            @if($canCheckClosure)
                                <form method="POST" action="{{ route('admin.bookings.attempts.resolve', [$booking->id, $attempt->id]) }}">
                                    @csrf
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">Periksa penutupan pembayaran</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Review --}}
        @if($booking->review)
        <div class="adm-card">
            <div class="adm-card-head"><h3>Ulasan</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Destinasi:</strong> {{ $booking->review->destination?->name ?? '-' }}</p>
                <div style="display:flex;gap:3px;margin:4px 0 10px;">
                    @for($i=1;$i<=5;$i++)
                        <i class="fa-solid fa-star" style="color:{{ $i <= $booking->review->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                    @endfor
                </div>
                <p>{{ $booking->review->comment ?? '-' }}</p>
                <small>Status: <strong>{{ __('review.audit_state.'.$booking->review->moderationState()) }}</strong></small>
            </div>
        </div>
        @endif
    </div>

    {{-- Right Column: Manage Booking --}}
    <div>
        <div class="adm-card" style="padding:24px;position:sticky;top:90px;">
            <h3 style="margin-top:0;color:var(--adm-primary);font-family:var(--adm-font-serif);">Kelola pemesanan</h3>
            <div style="margin-bottom:16px;padding:12px;background:var(--adm-bg);border-radius:8px;text-align:center;">
                <small style="color:var(--adm-text-muted);display:block;margin-bottom:4px;">Status saat ini</small>
                <strong style="font-size:14px;">{{ \App\Models\Booking::statusLabel($booking->status) }}</strong>
                @if($booking->refund_issued)
                    <small style="display:block;margin-top:4px;color:#065f46;font-weight:600;">
                        Pengembalian dana diproses{{ $booking->refunded_at ? ' (' . $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y H:i') . ')' : '' }}
                    </small>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.bookings.status', $booking->id) }}" data-confirm-unsaved data-explicit-submit
                  onsubmit="if (this.elements.status.value === '{{ \App\Models\Booking::STATUS_CANCELLED }}') admConfirmSubmit(event, 'Simpan pembatalan pemesanan beserta informasi pengembalian dana yang dipilih?', 'Simpan pembatalan')"
                  @if($errors->any()) data-restored-draft @endif>
                @csrf
                <div class="adm-form-group">
                    <label for="booking-status">Status baru</label>
                    @php
                        $statusOptions = $booking->allowedAdminStatuses();
                        $selectedStatus = old('status', $booking->status);
                        $canRecordRefund = $booking->isRefundEligible();
                    @endphp
                    <select id="booking-status" name="status" class="adm-form-control">
                        @foreach($statusOptions as $s)
                            <option value="{{ $s }}" @selected($selectedStatus === $s)>{{ \App\Models\Booking::statusLabel($s) }}</option>
                        @endforeach
                    </select>
                    <small class="adm-field-help">Pemesanan hanya dapat ditandai selesai setelah pembayaran terverifikasi.</small>
                </div>
                @if($canRecordRefund)
                <div id="booking-refund-group" class="adm-form-group" @if($selectedStatus !== \App\Models\Booking::STATUS_CANCELLED) hidden @endif>
                    <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;font-weight:500;">
                        @if($booking->refund_issued)
                            <input type="hidden" name="refund_issued" value="1">
                            <input type="checkbox" checked disabled style="margin-top:3px;">
                        @else
                            <input type="checkbox" id="booking-refund-issued" name="refund_issued" value="1" @checked(old('refund_issued')) style="margin-top:3px;">
                        @endif
                        <span>Pengembalian dana diproses secara manual melalui Midtrans</span>
                    </label>
                    <small class="adm-field-help">
                        @if($booking->refund_issued)
                            Pengembalian dana tercatat{{ $booking->refunded_at ? ' pada ' . $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y H:i') : '' }}.
                        @else
                            Centang setelah pengembalian dana diproses di Dasbor Midtrans.
                        @endif
                    </small>
                </div>
                @endif
                <div class="adm-form-group">
                    <label for="booking-reason">Alasan / catatan (opsional)</label>
                    <textarea id="booking-reason" name="reason" class="adm-form-control" rows="3">{{ old('reason', $booking->reason) }}</textarea>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary" style="width:100%;">Simpan perubahan pemesanan</button>
            </form>
            @if($canRecordRefund)
            <script>
                (function () {
                    const statusSelect = document.getElementById('booking-status');
                    const refundGroup = document.getElementById('booking-refund-group');
                    if (!statusSelect || !refundGroup) return;
                    const syncRefundVisibility = function () {
                        refundGroup.hidden = statusSelect.value !== '{{ \App\Models\Booking::STATUS_CANCELLED }}';
                    };
                    statusSelect.addEventListener('change', syncRefundVisibility);
                    syncRefundVisibility();
                })();
            </script>
            @endif

            @if($booking->email)
                <a href="mailto:{{ $booking->email }}?subject=Pemesanan Bali Scenic {{ $booking->booking_code }}"
                   class="adm-btn adm-btn-gold adm-btn-sm" style="margin-top:12px;width:100%;justify-content:center;">
                    <i class="fa-solid fa-reply" aria-hidden="true"></i> Email pelanggan
                </a>
            @endif

        </div>
    </div>
</div>
@endsection
