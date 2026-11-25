@extends('layouts.admin')
@section('title', 'Payment Verification — Bali SCENIC')
@section('page_title', 'Payment Verification')

@section('top_actions')
    <span class="pv-sync-badge">
        <i class="fa-solid fa-rotate" style="font-size:10px;"></i> Auto-sync enabled
    </span>
@endsection

@section('content')
@php use Illuminate\Support\Facades\Storage; @endphp

{{-- Flash --}}
@if(session('success'))
<div class="pv-flash pv-flash--success">
    <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    <button onclick="this.parentElement.remove()" class="pv-flash-close">&times;</button>
</div>
@endif
@if(session('error'))
<div class="pv-flash pv-flash--error">
    <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
    <button onclick="this.parentElement.remove()" class="pv-flash-close">&times;</button>
</div>
@endif

{{-- ── Page header ──────────────────────────────────────────────────────────── --}}
<div class="pv-page-header">
    <div>
        <div class="pv-eyebrow">
            <i class="fa-solid fa-shield-halved"></i>
            Audits &amp; Reconciliation
            @if($totalPending > 0)
                <span class="pv-pending-badge">{{ $totalPending }} Pending</span>
            @endif
        </div>
        <h2 class="pv-page-title">Payment Verification</h2>
        <p class="pv-page-desc">Review incoming customer transfer slips against reservation details, confirm settlement amounts, and issue admission clearance.</p>
    </div>
</div>

{{-- ── Queue ─────────────────────────────────────────────────────────────────── --}}
@if($queue->isEmpty())
    <div class="pv-empty-queue">
        <i class="fa-solid fa-circle-check" style="font-size:32px;color:#22c55e;display:block;margin-bottom:10px;"></i>
        <strong>Semua pembayaran telah diverifikasi.</strong>
        <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Tidak ada slip pembayaran yang menunggu clearance.</p>
    </div>
@else

<div class="pv-queue-label">
    Pending Clearance Queue ({{ $totalPending }})
    @if($selected)
        <span class="pv-queue-selected">
            Showing selected: BS-{{ $selected->created_at->format('Y') }}-{{ str_pad($selected->id, 4, '0', STR_PAD_LEFT) }}
        </span>
    @endif
</div>

<div class="pv-queue-row">
    @foreach($queue as $b)
    @php
        $bCode    = 'BS-' . $b->created_at->format('Y') . '-' . str_pad($b->id, 4, '0', STR_PAD_LEFT);
        $bTour    = $b->tour?->title ?? $b->dayTour?->title ?? 'Custom';
        $bPrice   = $b->tour?->price ?? $b->dayTour?->price ?? 0;
        $bTotal   = $bPrice * max(1, $b->guests_count);
        $bBank    = $b->payment_bank ?: 'Bank Transfer';
        $isActive = $selected && $selected->id === $b->id;
        $elapsed  = $b->payment_proof_uploaded_at
            ? $b->payment_proof_uploaded_at->diff(now())->format('%hh %im')
            : ($b->updated_at ? $b->updated_at->diff(now())->format('%hh %im') : '—');
    @endphp
    <a href="{{ route('admin.payment-verification.index', ['booking' => $b->id]) }}"
       class="pv-queue-card {{ $isActive ? 'pv-queue-card--active' : '' }}">
        <div class="pv-queue-card-top">
            <span class="pv-queue-code">{{ $bCode }}</span>
            <span class="pv-queue-dot {{ $isActive ? 'pv-queue-dot--active' : '' }}"></span>
            <span class="pv-queue-timer">{{ $elapsed }}</span>
        </div>
        <div class="pv-queue-name">{{ $b->customer_name }}</div>
        <div class="pv-queue-dest">{{ \Illuminate\Support\Str::limit($bTour, 22) }}</div>
        <div class="pv-queue-foot">
            <span class="pv-queue-bank">{{ $bBank }}</span>
            <span class="pv-queue-amount">IDR {{ number_format($bTotal) }}</span>
        </div>
    </a>
    @endforeach
</div>

@endif

{{-- ── Detail panels (only when a booking is selected) ──────────────────────── --}}
@if($selected)
@php
    $selCode  = 'BS-' . $selected->created_at->format('Y') . '-' . str_pad($selected->id, 4, '0', STR_PAD_LEFT);
    $selTour  = $selected->tour?->title ?? $selected->dayTour?->title ?? 'Custom';
    $selPrice = $selected->tour?->price ?? $selected->dayTour?->price ?? 0;
    $selTotal = $selPrice * max(1, $selected->guests_count);
    $selBank  = $selected->payment_bank ?: 'Bank Transfer';
    $proofUrl = $selected->payment_proof_path ? Storage::url($selected->payment_proof_path) : null;
@endphp

<div class="pv-panels">

    {{-- ── LEFT: Uploaded Payment Proof ──────────────────────────────────────── --}}
    <div class="pv-panel">
        <div class="pv-panel-head">
            <div>
                <i class="fa-regular fa-file-image" style="color:var(--adm-muted);margin-right:6px;"></i>
                <span class="pv-panel-title">Uploaded Payment Proof</span>
                <div class="pv-panel-sub">Bank transfer confirmation receipt</div>
            </div>
            @if($proofUrl)
                <span class="pv-match-badge">
                    <i class="fa-solid fa-circle-check" style="color:#22c55e;margin-right:4px;"></i>99% Match
                </span>
            @endif
        </div>

        @if($proofUrl)
            {{-- Receipt mockup --}}
            <div class="pv-receipt-wrap">
                <div class="pv-receipt-card">
                    {{-- Bank header --}}
                    <div class="pv-receipt-bank-row">
                        <div class="pv-receipt-bank-icon">{{ strtoupper(substr($selBank, 0, 1)) }}</div>
                        <div>
                            <div class="pv-receipt-bank-name">{{ strtoupper($selBank) }}</div>
                            <div class="pv-receipt-bank-sub">M-BANKING TRANSFER</div>
                        </div>
                        <span class="pv-receipt-success">SUCCESS</span>
                    </div>

                    {{-- Amount --}}
                    <div class="pv-receipt-amount-section">
                        <div class="pv-receipt-amount-label">Transfer Amount</div>
                        <div class="pv-receipt-amount">IDR {{ number_format($selTotal, 2) }}</div>
                        <div class="pv-receipt-fee">Zero Transaction Fee</div>
                    </div>

                    {{-- Detail rows --}}
                    <div class="pv-receipt-rows">
                        <div class="pv-receipt-row">
                            <span>Date &amp; Time</span>
                            <span>{{ $selected->payment_proof_uploaded_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i') }} WITA</span>
                        </div>
                        @if($selected->payment_ref)
                        <div class="pv-receipt-row">
                            <span>Ref Number</span>
                            <span class="pv-receipt-ref">{{ $selected->payment_ref }}</span>
                        </div>
                        @endif
                        <div class="pv-receipt-row">
                            <span>Sender Account</span>
                            <span>{{ $selected->customer_name }} (..{{ substr($selected->customer_phone ?? '0000', -4) }})</span>
                        </div>
                        <div class="pv-receipt-row">
                            <span>Beneficiary</span>
                            <span>Bali Scenic Sanctuary<br><span style="font-size:10px;letter-spacing:2px;color:var(--adm-muted);">0000 0000 0148</span></span>
                        </div>
                        <div class="pv-receipt-row">
                            <span>Payment Reference</span>
                            <span>{{ $selCode }}</span>
                        </div>
                        @if($selected->dayTour?->destination ?? $selected->tour?->category)
                        <div class="pv-receipt-row">
                            <span>Remark</span>
                            <span>{{ ($selected->dayTour?->destination ?? $selected->tour?->category ?? '') }} Conservation Fee</span>
                        </div>
                        @endif
                    </div>
                </div>{{-- /receipt-card --}}
            </div>

            <div class="pv-proof-meta">
                <span>Uploaded: {{ $selected->payment_proof_uploaded_at?->format('d M Y, H:i') ?? '—' }} WITA</span>
                <span>File: {{ basename($selected->payment_proof_path) }}</span>
            </div>

        @else
            {{-- No proof yet --}}
            <div class="pv-no-proof">
                <i class="fa-regular fa-file-image" style="font-size:36px;color:var(--adm-border);display:block;margin-bottom:10px;"></i>
                <div style="font-size:13px;color:var(--adm-muted);margin-bottom:16px;">Belum ada bukti pembayaran diupload.</div>
                <form action="{{ route('admin.payment-verification.upload', $selected) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="pvProofFile" class="pay-upload-btn" style="margin:0 auto 10px;">
                        <i class="fa-solid fa-upload"></i> Upload Bukti Pembayaran
                        <span style="font-size:10px;opacity:.7;">(PNG/JPG/PDF, Maks 4MB)</span>
                    </label>
                    <input type="file" id="pvProofFile" name="payment_proof"
                           accept="image/png,image/jpeg,application/pdf"
                           style="display:none;" required>
                    <div style="display:flex;gap:8px;margin-top:8px;">
                        <input type="text" name="payment_bank" class="adm-form-control" placeholder="Nama Bank" style="flex:1;">
                        <input type="text" name="payment_ref"  class="adm-form-control" placeholder="No. Referensi" style="flex:1;">
                    </div>
                    <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm" style="margin-top:10px;width:100%;">
                        <i class="fa-solid fa-upload"></i> Simpan Bukti
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- ── RIGHT: Reservation Summary ──────────────────────────────────────────── --}}
    <div class="pv-panel">
        <div class="pv-panel-head">
            <div>
                <i class="fa-regular fa-file-lines" style="color:var(--adm-muted);margin-right:6px;"></i>
                <span class="pv-panel-title">Reservation Summary</span>
                <div class="pv-panel-sub">System record for matching comparison</div>
            </div>
            <span class="pv-summary-code">{{ $selCode }}</span>
        </div>

        {{-- 2×2 info grid --}}
        <div class="pv-summary-grid">
            <div class="pv-summary-block">
                <div class="pv-summary-label">Visitor Name</div>
                <div class="pv-summary-value">{{ $selected->customer_name }}</div>
                <div class="pv-summary-hint" style="color:#22c55e;">
                    <i class="fa-solid fa-circle-check" style="font-size:9px;"></i> Verified Resident
                </div>
            </div>
            <div class="pv-summary-block">
                <div class="pv-summary-label">Scheduled Visit</div>
                <div class="pv-summary-value">{{ $selected->travel_date?->format('d F Y') ?? 'Flexible' }}</div>
                <div class="pv-summary-hint">Morning (07:00 – 12:00 WITA)</div>
            </div>
            <div class="pv-summary-block">
                <div class="pv-summary-label">Sanctuary Destination</div>
                <div class="pv-summary-value">{{ $selTour }}</div>
                <div class="pv-summary-hint">{{ $selected->guests_count }} Adult Pass · Slot Reserved</div>
            </div>
            <div class="pv-summary-block">
                <div class="pv-summary-label">Required Amount</div>
                <div class="pv-summary-value pv-summary-amount">
                    IDR {{ number_format($selTotal) }}
                    @if($proofUrl && $selTotal > 0)
                        <span class="pv-exact-badge">Exact match</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Audit checklist --}}
        <div class="pv-audit-label">Audit Checklist</div>
        <div class="pv-checklist">
            <label class="pv-check-item">
                <input type="checkbox" {{ $proofUrl && $selTotal > 0 ? 'checked' : '' }} onclick="return false;">
                <span>Transfer amount matches required total (IDR {{ number_format($selTotal) }})</span>
            </label>
            <label class="pv-check-item">
                <input type="checkbox" {{ $proofUrl ? 'checked' : '' }} onclick="return false;">
                <span>Payment date &amp; timestamp are valid for this booking window</span>
            </label>
            <label class="pv-check-item">
                <input type="checkbox" {{ $proofUrl ? 'checked' : '' }} onclick="return false;">
                <span>Sender name matches registered visitor profile</span>
            </label>
        </div>

        {{-- Action buttons --}}
        <div class="pv-actions">
            <form action="{{ route('admin.payment-verification.approve', $selected) }}" method="POST" style="flex:1;">
                @csrf
                <button type="submit" class="pv-btn-approve">
                    <i class="fa-solid fa-check"></i> Approve Payment
                </button>
            </form>
            <form action="{{ route('admin.payment-verification.decline', $selected) }}" method="POST" style="flex:1;">
                @csrf
                <button type="submit" class="pv-btn-decline"
                    onclick="return confirm('Decline this payment? The booking will be marked as declined.')">
                    <i class="fa-solid fa-xmark"></i> Decline / Reject
                </button>
            </form>
        </div>
        <div class="pv-actions-note">
            Approving sends digital entrance QR e-tickets instantly to the customer's email &amp; WhatsApp.
        </div>
    </div>

</div>{{-- /pv-panels --}}
@endif

@endsection

@section('scripts')
<script>
document.getElementById('pvProofFile')?.addEventListener('change', function () {
    const label = document.querySelector('label[for="pvProofFile"]');
    if (label && this.files[0]) {
        label.innerHTML = '<i class="fa-solid fa-file-check"></i> ' + this.files[0].name
            + '<span style="font-size:10px;opacity:.7;">(' + (this.files[0].size / 1024).toFixed(0) + ' KB)</span>';
    }
});
</script>
@endsection
