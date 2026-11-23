@extends('layouts.admin')
@section('title', 'Payment Settings')
@section('page_title', 'Payment Settings — Bali SCENIC')

@section('top_actions')
    <span class="pay-gateway-badge">
        <i class="fa-solid fa-circle" style="color:#22c55e;font-size:8px;"></i>
        2 Active Gateways
    </span>
    <a href="#" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-clock-rotate-left"></i> Audit Log
    </a>
@endsection

@section('content')
@php
    use Illuminate\Support\Facades\Storage;
    $s = fn(string $k, string $d = '') => \App\Models\SiteSetting::get($k, $d);
@endphp

{{-- Flash --}}
@if(session('success'))
<div class="pay-flash-success">
    <i class="fa-solid fa-circle-check"></i>
    {{ session('success') }}
    <button type="button" onclick="this.parentElement.remove()" class="pay-flash-close">&times;</button>
</div>
@endif

{{-- Page header --}}
<div class="pay-page-header">
    <div>
        <p class="pay-eyebrow">
            <i class="fa-solid fa-landmark" style="color:var(--adm-accent);margin-right:4px;"></i>
            Financial Clearance &amp; Gateways
        </p>
        <h2 class="pay-page-title">Payment Settings</h2>
        <p class="pay-page-desc">Configure manual settlement channels for approved visitor reservations.</p>
    </div>
    <div style="display:flex;gap:8px;align-items:flex-start;">
        <span class="pay-policy-badge">Steward Policy v{{ $s('payment_policy_version', '3.1') }}</span>
    </div>
</div>

<form action="{{ route('admin.settings.payment.update') }}" method="POST" id="paymentSettingsForm" enctype="multipart/form-data">
@csrf

{{-- ── Customer Display Notice ───────────────────────────────────────── --}}
<div class="pay-card pay-notice-card">
    <div class="pay-card-icon" style="background:#e0f2fe;">
        <i class="fa-solid fa-circle-info" style="color:#0284c7;"></i>
    </div>
    <div style="flex:1;">
        <div class="pay-notice-label">Customer Settlement Display Notice</div>
        <textarea name="payment_display_notice" class="adm-form-control pay-notice-textarea"
            placeholder="These financial credentials and QR codes are displayed exclusively to customers...">{{ old('payment_display_notice', $s('payment_display_notice', 'These financial credentials and QR codes are displayed exclusively to customers whose booking has been vetted and granted steward approval. No public checkout takes place prior to conservation quota validation.')) }}</textarea>
    </div>
</div>

{{-- ── Two gateways side by side ───────────────────────────────────────── --}}
<div class="pay-gateways-row">

    {{-- ── Bank Transfer ─────────────────────────────────── --}}
    <div class="pay-card">
        <div class="pay-gateway-head">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="pay-gateway-icon" style="background:#dcfce7;">
                    <i class="fa-solid fa-building-columns" style="color:#15803d;font-size:18px;"></i>
                </div>
                <div>
                    <div class="pay-gateway-title">Bank Transfer <span class="pay-primary-badge">Primary</span></div>
                    <div class="pay-gateway-sub">Manual verification channel via Indonesian RTGS / BI-FAST</div>
                </div>
            </div>
            <label class="pay-toggle">
                <input type="checkbox" name="payment_bank_transfer_enabled" value="1"
                    {{ $s('payment_bank_transfer_enabled', '1') == '1' ? 'checked' : '' }}>
                <span class="pay-toggle-track"></span>
                <span class="pay-toggle-label">Active</span>
            </label>
        </div>

        {{-- Vault card --}}
        <div class="pay-vault-card">
            <div class="pay-vault-label">
                <i class="fa-solid fa-vault" style="margin-right:4px;"></i> Designated Vault
                <i class="fa-solid fa-circle-check" style="color:#22c55e;margin-left:6px;font-size:11px;"></i>
            </div>
            <div class="pay-vault-bank">{{ $s('payment_bank_name', 'Bank Mandiri (Persero)') }}</div>
            <div class="pay-vault-account">{{ $s('payment_account_number', '0000  0000  0148') }}</div>
            <div class="pay-vault-holder-label">Beneficiary Account</div>
            <div class="pay-vault-holder">{{ $s('payment_account_name', 'Bali Scenic Sanctuary Reserve') }}</div>
            <a href="#" class="pay-vault-link"><i class="fa-solid fa-arrow-up-right-from-square" style="margin-right:4px;"></i>Bingo Branch</a>
        </div>

        {{-- Fields --}}
        <div class="pay-fields">
            <div class="pay-field-group">
                <label class="pay-label">Settlement Financial Institution</label>
                <select name="payment_bank_name" class="adm-form-control pay-select">
                    @php
                        $banks = ['Bank Mandiri (Persero)','Bank BCA','Bank BRI','Bank BNI','Bank CIMB Niaga','Bank Danamon','Other'];
                        $cur = $s('payment_bank_name', 'Bank Mandiri (Persero)');
                    @endphp
                    @foreach($banks as $bank)
                        <option value="{{ $bank }}" {{ $cur === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                    @endforeach
                </select>
                <div class="pay-field-hint">These financial credentials are for settlement reference only.</div>
            </div>

            <div class="pay-fields-row">
                <div class="pay-field-group">
                    <label class="pay-label">Account Number</label>
                    <input type="text" name="payment_account_number" class="adm-form-control pay-mono"
                        value="{{ old('payment_account_number', $s('payment_account_number', '0000 0000 0148')) }}"
                        placeholder="xxxx xxxx xxxx xxxx">
                </div>
                <div class="pay-field-group">
                    <label class="pay-label">Branch / SWIFT Identifier</label>
                    <input type="text" name="payment_branch" class="adm-form-control"
                        value="{{ old('payment_branch', $s('payment_branch', 'Singaraja Branch')) }}"
                        placeholder="e.g. Singaraja Branch">
                </div>
            </div>

            <div class="pay-field-group">
                <label class="pay-label">Beneficiary / Account Holder Name</label>
                <input type="text" name="payment_account_name" class="adm-form-control"
                    value="{{ old('payment_account_name', $s('payment_account_name', 'Bali Scenic Sanctuary Reserve')) }}"
                    placeholder="Legal entity name">
                <div class="pay-field-hint">Must match the legal company name registered with conservation licensing.</div>
            </div>

            <div class="pay-reconcile-row">
                <label class="pay-check-row">
                    <input type="checkbox" checked disabled> Manual reconciliation enabled
                </label>
                <a href="#" class="pay-link">Verify API Connection →</a>
            </div>
        </div>
    </div>

    {{-- ── QRIS ──────────────────────────────────────────── --}}
    <div class="pay-card">
        <div class="pay-gateway-head">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="pay-gateway-icon" style="background:#fef9c3;">
                    <i class="fa-solid fa-qrcode" style="color:#ca8a04;font-size:18px;"></i>
                </div>
                <div>
                    <div class="pay-gateway-title">
                        QRIS <span style="display:block;font-size:11px;font-weight:500;color:var(--adm-muted);">Dynamic &amp; Static</span>
                    </div>
                    <div class="pay-gateway-sub">Instant settlement across all e-wallets and Indonesian m-Banking</div>
                </div>
            </div>
            <label class="pay-toggle">
                <input type="checkbox" name="payment_qris_enabled" value="1"
                    {{ $s('payment_qris_enabled', '1') == '1' ? 'checked' : '' }}>
                <span class="pay-toggle-track"></span>
                <span class="pay-toggle-label">Active</span>
            </label>
        </div>

        {{-- QR preview area --}}
        @php
            $qrisPath = \App\Models\SiteSetting::get('payment_qris_image_path', '');
            $qrisUrl  = $qrisPath ? Storage::url($qrisPath) : null;
        @endphp
        <div class="pay-qr-area">
            <div class="pay-qr-box" id="qrisPreviewBox">
                @if($qrisUrl)
                    <img id="qrisPreviewImg" src="{{ $qrisUrl }}" alt="QRIS Code"
                         style="width:100%;height:100%;object-fit:contain;border-radius:6px;cursor:pointer;"
                         onclick="openQrisModal(this.src)">
                @else
                    <div class="pay-qr-placeholder" id="qrisPlaceholder">
                        <i class="fa-solid fa-qrcode" style="font-size:64px;color:var(--adm-border);"></i>
                        <div style="font-size:11px;color:var(--adm-muted);margin-top:8px;">BALI SCENIC ECOTOURISM</div>
                    </div>
                @endif
            </div>
            <div class="pay-qr-meta">
                <div class="pay-qr-meta-row">
                    <span class="pay-qr-meta-label">Active QR Code Payload</span>
                    @if($qrisUrl)
                        <span class="pay-qr-meta-value pay-qr-payload">{{ basename($qrisPath) }}</span>
                        <span class="pay-qr-meta-hint">• Gambar tersimpan di server</span>
                    @else
                        <span class="pay-qr-meta-value pay-qr-payload" style="color:var(--adm-muted);">Belum ada gambar diupload</span>
                    @endif
                </div>
                <div class="pay-qr-upload-row">
                    <label class="pay-upload-btn" for="qrisFileInput">
                        <i class="fa-solid fa-upload"></i> Upload New QRIS Image
                        <span style="font-size:10px;">(PNG/JPG, Maks 2MB)</span>
                        <input type="file" id="qrisFileInput" name="payment_qris_image"
                               accept="image/png,image/jpeg"
                               onchange="previewQrisImage(this)">
                    </label>
                    <span id="qrisFileName" style="font-size:11px;color:var(--adm-muted);margin-top:4px;display:block;"></span>
                </div>
            </div>
        </div>

        {{-- Fields --}}
        <div class="pay-fields">
            <div class="pay-fields-row">
                <div class="pay-field-group">
                    <label class="pay-label">Registered Merchant Name</label>
                    <input type="text" name="payment_qris_merchant_name" class="adm-form-control"
                        value="{{ old('payment_qris_merchant_name', $s('payment_qris_merchant_name', 'Bali Scenic Ecotourism')) }}"
                        placeholder="As registered with QRIS">
                </div>
                <div class="pay-field-group">
                    <label class="pay-label">Merchant ID (NMID)</label>
                    <input type="text" name="payment_qris_merchant_id" class="adm-form-control pay-mono"
                        value="{{ old('payment_qris_merchant_id', $s('payment_qris_merchant_id', 'ID1029361756')) }}"
                        placeholder="ID0000000000">
                </div>
            </div>

            <div class="pay-field-group">
                <label class="pay-label">Automatic Instruction Text Shown to Guest</label>
                <div class="pay-instruction-box">
                    Customers will scan the QR code via GoPay, OVO, Dana, BCA Mobile, or any Indonesian banking app.
                </div>
            </div>

            <div class="pay-reconcile-row">
                <span class="pay-field-hint">• Two payment processing surcharge</span>
                @php $qrisUrlForTest = \App\Models\SiteSetting::get('payment_qris_image_path','') ? Storage::url(\App\Models\SiteSetting::get('payment_qris_image_path')) : null; @endphp
                @if($qrisUrlForTest)
                    <a href="#" class="pay-link" onclick="openQrisModal('{{ $qrisUrlForTest }}'); return false;">Test QR Payload →</a>
                @else
                    <span class="pay-link" style="opacity:.4;cursor:not-allowed;" title="Upload gambar QRIS terlebih dahulu">Test QR Payload →</span>
                @endif
            </div>
        </div>
    </div>

</div>{{-- /gateways row --}}

{{-- ── Security & Operational Settlement Rules ──────────────────────── --}}
<div class="pay-card pay-rules-card">
    <div class="pay-rules-head">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="pay-gateway-icon" style="background:#f3e8ff;">
                <i class="fa-solid fa-shield-halved" style="color:#7c3aed;font-size:16px;"></i>
            </div>
            <div>
                <div class="pay-gateway-title">Security &amp; Operational Settlement Rules</div>
                <div class="pay-gateway-sub">Prevent booking deadlocks and preserve strict wilderness capacity limits.</div>
            </div>
        </div>
        <span class="pay-scheduler-badge">
            <i class="fa-solid fa-robot" style="margin-right:4px;"></i>Automated Scheduler: Active
        </span>
    </div>

    <div class="pay-rules-grid">
        {{-- Expiry window --}}
        <div class="pay-rule-block">
            <div class="pay-rule-head">
                <div>
                    <div class="pay-rule-title">
                        <i class="fa-regular fa-clock" style="color:var(--adm-accent);margin-right:6px;"></i>
                        Payment Expiration Window
                    </div>
                    <p class="pay-rule-desc">Duration allocated to guest for submitting authentic proof of transfer before a system releases conservation reservation to pool.</p>
                </div>
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--adm-muted);font-size:14px;"></i>
            </div>
            <select name="payment_expiry_hours" class="adm-form-control pay-select">
                @foreach([6 => '6 Hours from steward approval (Standard)', 12 => '12 Hours', 24 => '24 Hours', 48 => '48 Hours'] as $h => $label)
                    <option value="{{ $h }}" {{ (int)$s('payment_expiry_hours', '6') === $h ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <div class="pay-rule-note">
                <i class="fa-solid fa-rotate" style="color:var(--adm-accent);margin-right:4px;"></i>
                Automatic quota unlocking triggered at expiration
            </div>
        </div>

        {{-- Steward alerts --}}
        <div class="pay-rule-block">
            <div class="pay-rule-head">
                <div>
                    <div class="pay-rule-title">
                        <i class="fa-solid fa-bell" style="color:var(--adm-accent);margin-right:6px;"></i>
                        Steward Notification &amp; Auto-Alerts
                    </div>
                    <p class="pay-rule-desc">Trigger proactive internal dispatch alerts to duty stewards when an approved reservation slip remains unverified.</p>
                </div>
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--adm-muted);font-size:14px;"></i>
            </div>
            <select name="payment_steward_alert_hours" class="adm-form-control pay-select">
                @foreach([1 => '1 Hour', 2 => '2 Hours before expiry (Recommended)', 4 => '4 Hours', 6 => '6 Hours'] as $h => $label)
                    <option value="{{ $h }}" {{ (int)$s('payment_steward_alert_hours', '2') === $h ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <label class="pay-check-row" style="margin-top:10px;">
                <input type="checkbox" name="payment_whatsapp_ping" value="1"
                    {{ $s('payment_whatsapp_ping', '1') == '1' ? 'checked' : '' }}>
                WhatsApp dispatch ping sent to duty station
            </label>
        </div>
    </div>
</div>

{{-- ── Audit trail --}}
<div class="pay-audit-row">
    <i class="fa-solid fa-file-shield" style="color:var(--adm-muted);margin-right:6px;"></i>
    <span class="pay-audit-label">Steward Audit Trail Logged</span>
    <span class="pay-audit-meta">Last modified by {{ auth()->user()->name }} on {{ now()->format('d M Y \a\t h:i A') }}</span>
</div>

{{-- ── Footer actions --}}
<div class="pay-footer-actions">
    <a href="{{ route('admin.settings.index') }}" class="adm-btn adm-btn-outline">
        Discard Changes
    </a>
    <button type="submit" class="adm-btn adm-btn-primary pay-save-btn">
        <i class="fa-solid fa-floppy-disk"></i> Save Settings
    </button>
</div>

</form>

{{-- ── QRIS Preview Modal ────────────────────────────────────────────── --}}
<div id="qrisModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;">
    <div style="background:white;border-radius:12px;padding:24px;max-width:400px;width:90%;text-align:center;position:relative;">
        <button onclick="closeQrisModal()" style="position:absolute;top:10px;right:12px;background:none;border:none;font-size:22px;cursor:pointer;color:#6b7280;">&times;</button>
        <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:#6b7280;margin:0 0 12px;">QR Code Preview</p>
        <img id="qrisModalImg" src="" alt="QRIS"
             style="max-width:100%;border:1px solid #e5e7eb;border-radius:8px;">
        <p style="font-size:11px;color:#9ca3af;margin:10px 0 0;">Scan untuk memverifikasi gateway aktif</p>
        <a id="qrisModalDownload" href="#" download class="adm-btn adm-btn-outline adm-btn-sm" style="margin-top:12px;display:inline-block;">
            <i class="fa-solid fa-download"></i> Download
        </a>
    </div>
</div>

@section('scripts')
<script>
// Live preview saat memilih file
function previewQrisImage(input) {
    const file = input.files[0];
    if (!file) return;

    // Validasi ukuran (2MB)
    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file terlalu besar. Maksimal 2MB.');
        input.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        const box = document.getElementById('qrisPreviewBox');
        // Ganti placeholder dengan preview
        box.innerHTML = '<img src="' + e.target.result + '" alt="QRIS Preview" ' +
            'style="width:100%;height:100%;object-fit:contain;border-radius:6px;cursor:pointer;" ' +
            'onclick="openQrisModal(this.src)">';
        // Tampilkan nama file
        const nameEl = document.getElementById('qrisFileName');
        if (nameEl) nameEl.textContent = '✓ ' + file.name;
    };
    reader.readAsDataURL(file);
}

// Buka modal preview
function openQrisModal(src) {
    document.getElementById('qrisModalImg').src = src;
    document.getElementById('qrisModalDownload').href = src;
    const modal = document.getElementById('qrisModal');
    modal.style.display = 'flex';
}

// Tutup modal
function closeQrisModal() {
    document.getElementById('qrisModal').style.display = 'none';
}

// Tutup jika klik di luar modal
document.getElementById('qrisModal').addEventListener('click', function(e) {
    if (e.target === this) closeQrisModal();
});
</script>
@endsection
