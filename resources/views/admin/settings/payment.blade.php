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
    $s        = fn(string $k, string $d = '') => \App\Models\SiteSetting::get($k, $d);
    $qrisPath = \App\Models\SiteSetting::get('payment_qris_image_path', '');
    $qrisUrl  = $qrisPath ? Storage::url($qrisPath) : null;
@endphp

{{-- ── Flash ──────────────────────────────────────────────────────────── --}}
@if(session('success'))
<div class="pay-flash-success">
    <i class="fa-solid fa-circle-check"></i>
    <span>{{ session('success') }}</span>
    <button type="button" onclick="this.parentElement.remove()" class="pay-flash-close">&times;</button>
</div>
@endif

{{-- ── Page header ─────────────────────────────────────────────────────── --}}
<div class="pay-page-header">
    <div>
        <p class="pay-eyebrow">
            <i class="fa-solid fa-landmark" style="color:var(--adm-accent);margin-right:4px;"></i>
            Financial Clearance &amp; Gateways
        </p>
        <h2 class="pay-page-title">Payment Settings</h2>
        <p class="pay-page-desc">Configure manual settlement channels for approved visitor reservations.</p>
    </div>
    <span class="pay-policy-badge">Steward Policy v{{ $s('payment_policy_version', '3.1') }}</span>
</div>

<form action="{{ route('admin.settings.payment.update') }}" method="POST" enctype="multipart/form-data">
@csrf

{{-- ── Customer Display Notice ───────────────────────────────────────── --}}
<div class="pay-notice-card">
    <div class="pay-card-icon" style="background:#e0f2fe;flex-shrink:0;">
        <i class="fa-solid fa-circle-info" style="color:#0284c7;font-size:16px;"></i>
    </div>
    <div style="flex:1;min-width:0;">
        <div class="pay-notice-label">Customer Settlement Display Notice</div>
        <textarea name="payment_display_notice" class="adm-form-control pay-notice-textarea" rows="3">{{ old('payment_display_notice', $s('payment_display_notice', 'These financial credentials and QR codes are displayed exclusively to customers whose booking has been vetted and granted steward approval. No public checkout takes place prior to conservation quota validation.')) }}</textarea>
    </div>
</div>

{{-- ── Two gateways ────────────────────────────────────────────────────── --}}
<div class="pay-gateways-row">

    {{-- Bank Transfer --}}
    <div class="pay-card">
        <div class="pay-gateway-head">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <div class="pay-gateway-icon" style="background:#dcfce7;flex-shrink:0;">
                    <i class="fa-solid fa-building-columns" style="color:#15803d;font-size:18px;"></i>
                </div>
                <div style="min-width:0;">
                    <div class="pay-gateway-title">Bank Transfer <span class="pay-primary-badge">Primary</span></div>
                    <div class="pay-gateway-sub">Manual verification channel via Indonesian RTGS / BI-FAST</div>
                </div>
            </div>
            <label class="pay-toggle" style="flex-shrink:0;">
                <input type="checkbox" name="payment_bank_transfer_enabled" value="1"
                    {{ $s('payment_bank_transfer_enabled', '1') == '1' ? 'checked' : '' }}>
                <span class="pay-toggle-track"></span>
                <span class="pay-toggle-label">Active</span>
            </label>
        </div>

        <div class="pay-vault-card">
            <div class="pay-vault-label">
                <i class="fa-solid fa-vault" style="margin-right:4px;"></i>Designated Vault
                <i class="fa-solid fa-circle-check" style="color:#22c55e;margin-left:6px;font-size:10px;"></i>
            </div>
            <div class="pay-vault-bank">{{ $s('payment_bank_name', 'Bank Mandiri (Persero)') }}</div>
            <div class="pay-vault-account">{{ $s('payment_account_number', '0000  0000  0148') }}</div>
            <div class="pay-vault-holder-label">Beneficiary Account</div>
            <div class="pay-vault-holder">{{ $s('payment_account_name', 'Bali Scenic Sanctuary Reserve') }}</div>
            <a href="#" class="pay-vault-link">
                <i class="fa-solid fa-arrow-up-right-from-square" style="margin-right:3px;"></i>Bingo Branch
            </a>
        </div>

        <div class="pay-fields">
            <div class="pay-field-group">
                <label class="pay-label">Settlement Financial Institution</label>
                <select name="payment_bank_name" class="adm-form-control">
                    @php
                        $banks = ['Bank Mandiri (Persero)','Bank BCA','Bank BRI','Bank BNI','Bank CIMB Niaga','Bank Danamon','Other'];
                        $cur   = $s('payment_bank_name', 'Bank Mandiri (Persero)');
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
            </div>
        </div>
    </div>

    {{-- QRIS --}}
    <div class="pay-card">
        <div class="pay-gateway-head">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <div class="pay-gateway-icon" style="background:#fef9c3;flex-shrink:0;">
                    <i class="fa-solid fa-qrcode" style="color:#ca8a04;font-size:18px;"></i>
                </div>
                <div style="min-width:0;">
                    <div class="pay-gateway-title">QRIS
                        <span style="font-size:11px;font-weight:500;color:var(--adm-muted);margin-left:4px;">Dynamic &amp; Static</span>
                    </div>
                    <div class="pay-gateway-sub">Instant settlement across all e-wallets and Indonesian m-Banking</div>
                </div>
            </div>
            <label class="pay-toggle" style="flex-shrink:0;">
                <input type="checkbox" name="payment_qris_enabled" value="1"
                    {{ $s('payment_qris_enabled', '1') == '1' ? 'checked' : '' }}>
                <span class="pay-toggle-track"></span>
                <span class="pay-toggle-label">Active</span>
            </label>
        </div>

        <div class="pay-qr-area">
            {{-- Preview box --}}
            <div class="pay-qr-box" id="qrisPreviewBox">
                @if($qrisUrl)
                    <img src="{{ $qrisUrl }}" alt="QRIS"
                         style="width:100%;height:100%;object-fit:contain;border-radius:6px;cursor:pointer;"
                         onclick="openQrisModal('{{ $qrisUrl }}')">
                @else
                    <div style="text-align:center;">
                        <i class="fa-solid fa-qrcode" style="font-size:48px;color:#d1d5db;"></i>
                        <div style="font-size:10px;color:var(--adm-muted);margin-top:6px;line-height:1.3;">BALI SCENIC<br>ECOTOURISM</div>
                    </div>
                @endif
            </div>

            {{-- Meta + upload --}}
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:8px;">
                <div id="qrisPayloadLabel">
                    <div class="pay-qr-meta-label">Active QR Code Payload</div>
                    @if($qrisUrl)
                        <div class="pay-qr-payload">{{ basename($qrisPath) }}</div>
                        <div style="font-size:11px;color:var(--adm-muted);">• Tersimpan di server</div>
                    @else
                        <div style="font-size:12px;color:var(--adm-muted);">Belum ada gambar diupload</div>
                    @endif
                </div>

                {{-- Custom upload button — file input hidden, label acts as trigger --}}
                <div>
                    <label for="qrisFileInput" class="pay-upload-btn">
                        <i class="fa-solid fa-upload"></i> Upload New QRIS Image
                        <span style="font-size:10px;opacity:.7;">(PNG/JPG, Maks 2MB)</span>
                    </label>
                    <input type="file" id="qrisFileInput" name="payment_qris_image"
                           accept="image/png,image/jpeg"
                           style="display:none;"
                           onchange="previewQrisImage(this)">
                    <div id="qrisFileName" style="font-size:11px;color:#15803d;margin-top:4px;"></div>
                </div>
            </div>
        </div>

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
                <a href="#" class="pay-link" id="testQrBtn" onclick="testQrPayload(); return false;">Test QR Payload →</a>
            </div>
        </div>
    </div>

</div>{{-- /gateways --}}

{{-- ── Security & Operational Settlement Rules ──────────────────────── --}}
<div class="pay-card pay-rules-card">
    <div class="pay-rules-head">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="pay-gateway-icon" style="background:#f3e8ff;flex-shrink:0;">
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
        <div class="pay-rule-block">
            <div class="pay-rule-head">
                <div>
                    <div class="pay-rule-title">
                        <i class="fa-regular fa-clock" style="color:var(--adm-accent);margin-right:6px;"></i>Payment Expiration Window
                    </div>
                    <p class="pay-rule-desc">Duration allocated to guest for submitting authentic proof of transfer before a system releases conservation reservation to pool.</p>
                </div>
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--adm-muted);font-size:13px;flex-shrink:0;"></i>
            </div>
            <select name="payment_expiry_hours" class="adm-form-control">
                @foreach([6=>'6 Hours from steward approval (Standard)',12=>'12 Hours',24=>'24 Hours',48=>'48 Hours'] as $h=>$lbl)
                    <option value="{{ $h }}" {{ (int)$s('payment_expiry_hours','6')===$h ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
            <div class="pay-rule-note">
                <i class="fa-solid fa-rotate" style="color:var(--adm-accent);margin-right:4px;"></i>
                Automatic quota unlocking triggered at expiration
            </div>
        </div>

        <div class="pay-rule-block">
            <div class="pay-rule-head">
                <div>
                    <div class="pay-rule-title">
                        <i class="fa-solid fa-bell" style="color:var(--adm-accent);margin-right:6px;"></i>Steward Notification &amp; Auto-Alerts
                    </div>
                    <p class="pay-rule-desc">Trigger proactive internal dispatch alerts to duty stewards when an approved reservation slip remains unverified.</p>
                </div>
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--adm-muted);font-size:13px;flex-shrink:0;"></i>
            </div>
            <select name="payment_steward_alert_hours" class="adm-form-control">
                @foreach([1=>'1 Hour',2=>'2 Hours before expiry (Recommended)',4=>'4 Hours',6=>'6 Hours'] as $h=>$lbl)
                    <option value="{{ $h }}" {{ (int)$s('payment_steward_alert_hours','2')===$h ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
            <label class="pay-check-row" style="margin-top:8px;">
                <input type="checkbox" name="payment_whatsapp_ping" value="1"
                    {{ $s('payment_whatsapp_ping','1')=='1' ? 'checked' : '' }}>
                WhatsApp dispatch ping sent to duty station
            </label>
        </div>
    </div>
</div>

{{-- ── Audit trail ──────────────────────────────────────────────────── --}}
<div class="pay-audit-row">
    <i class="fa-solid fa-file-shield" style="color:var(--adm-muted);"></i>
    <span class="pay-audit-label">Steward Audit Trail Logged</span>
    <span class="pay-audit-meta">Last modified by {{ auth()->user()->name }} on {{ now()->format('d M Y \a\t h:i A') }}</span>
</div>

{{-- ── Footer actions ───────────────────────────────────────────────── --}}
<div class="pay-footer-actions">
    <a href="{{ route('admin.settings.index') }}" class="adm-btn adm-btn-outline">Discard Changes</a>
    <button type="submit" class="adm-btn adm-btn-primary" style="min-width:140px;">
        <i class="fa-solid fa-floppy-disk"></i> Save Settings
    </button>
</div>

</form>

{{-- ── QRIS Preview Modal ────────────────────────────────────────────── --}}
<div id="qrisModal" class="pay-modal-backdrop" style="display:none;">
    <div class="pay-modal-box">
        <button onclick="closeQrisModal()" class="pay-modal-close">&times;</button>
        <p class="pay-modal-title">QR Code Preview</p>
        <img id="qrisModalImg" src="" alt="QRIS" class="pay-modal-img">
        <p style="font-size:11px;color:#9ca3af;margin:8px 0 12px;">Scan untuk memverifikasi gateway aktif</p>
        <a id="qrisModalDownload" href="#" download class="adm-btn adm-btn-outline adm-btn-sm">
            <i class="fa-solid fa-download"></i> Download
        </a>
    </div>
</div>

@endsection

@section('scripts')
<script>
// Saved URL from server (populated after save)
var savedQrisUrl = @json($qrisUrl ?? '');

// Tracks the data-URL of a newly selected file (before save)
var pendingQrisPreview = null;

function previewQrisImage(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file terlalu besar. Maksimal 2MB.');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        pendingQrisPreview = e.target.result;

        // Update preview box
        const box = document.getElementById('qrisPreviewBox');
        box.innerHTML = '<img src="' + e.target.result + '" alt="QRIS Preview"'
            + ' style="width:100%;height:100%;object-fit:contain;border-radius:6px;cursor:pointer;"'
            + ' onclick="openQrisModal(this.src)">';

        // Update file name label
        const nameEl = document.getElementById('qrisFileName');
        if (nameEl) nameEl.textContent = '✓ ' + file.name;

        // Update payload label
        const payloadEl = document.getElementById('qrisPayloadLabel');
        if (payloadEl) {
            payloadEl.innerHTML = '<div class="pay-qr-payload">' + file.name + '</div>'
                + '<div style="font-size:11px;color:#ca8a04;">• Belum disimpan — klik Save Settings</div>';
        }
    };
    reader.readAsDataURL(file);
}

function testQrPayload() {
    // Priority: newly selected file > saved server image
    const src = pendingQrisPreview || savedQrisUrl;
    if (!src) {
        alert('Belum ada gambar QRIS. Pilih file terlebih dahulu atau simpan setelah upload.');
        return;
    }
    openQrisModal(src);
}

function openQrisModal(src) {
    document.getElementById('qrisModalImg').src = src;
    document.getElementById('qrisModalDownload').href = src;
    document.getElementById('qrisModal').style.display = 'flex';
}

function closeQrisModal() {
    document.getElementById('qrisModal').style.display = 'none';
}

document.getElementById('qrisModal').addEventListener('click', function(e) {
    if (e.target === this) closeQrisModal();
});
</script>
@endsection
