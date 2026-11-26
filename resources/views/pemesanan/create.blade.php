@extends('layouts.app')
@section('title', __('app.booking_create_title') . ' — Bali Scenic')
@section('body_class', 'page-booking')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

    @section('content')
<section class="usr-section" style="padding-top:40px;">
<div class="container-page">

    {{-- ── Stepper ── --}}
    <div class="bk-stepper-fw">
        <div class="bk-step-fw bk-step-fw--active">
            <div class="bk-step-fw-circle">1</div>
            <span class="bk-step-fw-label">{{ app()->getLocale() === 'id' ? '1. Pemesanan' : '1. Booking' }}</span>
        </div>
        <div class="bk-step-fw-line"></div>
        <div class="bk-step-fw">
            <div class="bk-step-fw-circle">2</div>
            <span class="bk-step-fw-label">{{ app()->getLocale() === 'id' ? '2. Pembayaran' : '2. Payment' }}</span>
        </div>
        <div class="bk-step-fw-line"></div>
        <div class="bk-step-fw">
            <div class="bk-step-fw-circle">3</div>
            <span class="bk-step-fw-label">3. E-Ticket</span>
        </div>
    </div>

    {{-- ── Notice banner ── --}}
    <div class="bk-notice">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <span>
            {{ app()->getLocale() === 'id'
                ? 'Pemesanan dibuat terlebih dahulu, lalu pembayaran aman melalui Midtrans Snap.'
                : 'Your booking is created first, then payment is completed securely through Midtrans Snap.' }}
        </span>
    </div>

    {{-- ── Validation errors ── --}}
    @if($errors->any())
        <div style="margin-bottom:20px;padding:14px 18px;background:#fef2f2;border-radius:12px;border:1px solid #fecaca;">
            <ul style="margin:0;padding-left:18px;font-size:13px;color:#991b1b;">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- ── 2-column layout ── --}}
    <form method="POST" action="{{ route('pemesanan.store') }}" id="bookingForm">
        @csrf

        <div class="bk-layout">

            {{-- ── LEFT — form ── --}}
            <div class="bk-col-form">

                {{-- Destination selector --}}
                <div class="bk-card">
                    <h2 class="bk-card-title">
                        {{ app()->getLocale() === 'id' ? 'Destinasi' : 'Destination' }}
                    </h2>

                    @if($destinasi)
                        {{-- Destination pre-selected --}}
                        <input type="hidden" name="destinasi_id" value="{{ $destinasi->id }}"
                               data-price="{{ $destinasi->harga_tiket }}">
                        <div class="bk-dest-preview">
                            @php $foto = $destinasi->foto->first(); @endphp
                            @if($foto)
                                <img src="{{ $foto->url }}" alt="{{ $destinasi->nama_destinasi }}"
                                     class="bk-dest-preview-img">
                            @endif
                            <div>
                                <p class="bk-dest-preview-name">{{ $destinasi->nama_destinasi }}</p>
                                <p class="bk-dest-preview-loc">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                    {{ $destinasi->lokasi ?? 'Bali' }}, Indonesia
                                </p>
                                <p class="bk-dest-preview-price">
                                    {{ $destinasi->harga_format }}
                                    <span>/ {{ app()->getLocale() === 'id' ? 'tiket' : 'ticket' }}</span>
                                </p>
                            </div>
                        </div>
                    @else
                        {{-- Free destination selection --}}
                        <div class="bk-field">
                            <label for="destinasi_id" class="bk-label">
                                {{ app()->getLocale() === 'id' ? 'Pilih Destinasi' : 'Select Destination' }}
                                <span class="bk-required">*</span>
                            </label>
                            <select id="destinasi_id" name="destinasi_id" class="bk-input" required
                                    onchange="updateSummaryFromSelect(this)">
                                <option value="">
                                    {{ app()->getLocale() === 'id' ? '-- Pilih destinasi --' : '-- Select a destination --' }}
                                </option>
                                @foreach($semuaDestinasi as $d)
                                    <option value="{{ $d->id }}"
                                            data-price="{{ $d->harga_tiket }}"
                                            data-name="{{ $d->nama_destinasi }}"
                                            {{ old('destinasi_id') == $d->id ? 'selected' : '' }}>
                                        {{ $d->nama_destinasi }} — {{ $d->harga_format }}
                                    </option>
                                @endforeach
                            </select>
                            @error('destinasi_id')
                                <span class="bk-error">{{ $message }}</span>
                            @enderror
                        </div>
                    @endif
                </div>

                {{-- Visit details --}}
                <div class="bk-card">
                    <h2 class="bk-card-title">
                        {{ app()->getLocale() === 'id' ? 'Detail Kunjungan' : 'Visit Details' }}
                    </h2>

                    <div class="bk-field">
                        <label for="tanggal_kunjungan" class="bk-label">
                            {{ __('app.booking_visit_date') }} <span class="bk-required">*</span>
                        </label>
                        <input type="date" id="tanggal_kunjungan" name="tanggal_kunjungan"
                               class="bk-input"
                               value="{{ old('tanggal_kunjungan') }}"
                               min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                               required
                               onchange="updateSummaryDate(this.value)">
                        @error('tanggal_kunjungan')
                            <span class="bk-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="bk-field">
                        <label for="jumlah_tiket" class="bk-label">
                            {{ __('app.booking_num_tickets') }} <span class="bk-required">*</span>
                        </label>
                        <div class="bk-qty-wrap">
                            <button type="button" class="bk-qty-btn" onclick="changeQty(-1)" aria-label="Kurang">
                                <i class="fa-solid fa-minus" aria-hidden="true"></i>
                            </button>
                            <input type="number" id="jumlah_tiket" name="jumlah_tiket"
                                   class="bk-qty-input"
                                   value="{{ old('jumlah_tiket', 1) }}"
                                   min="1" max="20" required
                                   onchange="updateSummaryQty(parseInt(this.value) || 1)">
                            <button type="button" class="bk-qty-btn" onclick="changeQty(1)" aria-label="Tambah">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('jumlah_tiket')
                            <span class="bk-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                {{-- Lead visitor details --}}
                <div class="bk-card">
                    <h2 class="bk-card-title">
                        {{ app()->getLocale() === 'id' ? 'Data Pemesan' : 'Visitor Details' }}
                    </h2>

                    <div class="bk-field">
                        <label for="nama_pemesan" class="bk-label">
                            {{ __('app.booking_full_name') }} <span class="bk-required">*</span>
                        </label>
                        <input type="text" id="nama_pemesan" name="nama_pemesan"
                               class="bk-input"
                               value="{{ old('nama_pemesan', auth()->user()->nama) }}"
                               maxlength="100" required>
                        @error('nama_pemesan')
                            <span class="bk-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="bk-row">
                        <div class="bk-field">
                            <label for="email" class="bk-label">
                                {{ __('app.booking_email') }} <span class="bk-required">*</span>
                            </label>
                            <input type="email" id="email" name="email"
                                   class="bk-input"
                                   value="{{ old('email', auth()->user()->email) }}"
                                   maxlength="100" required>
                            @error('email')
                                <span class="bk-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="bk-field">
                            <label for="no_telepon" class="bk-label">
                                {{ __('app.booking_phone') }} <span class="bk-required">*</span>
                            </label>
                            <input type="tel" id="no_telepon" name="no_telepon"
                                   class="bk-input"
                                   value="{{ old('no_telepon', auth()->user()->no_telepon ?? '') }}"
                                   maxlength="20" required>
                            @error('no_telepon')
                                <span class="bk-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="bk-field">
                        <label for="alamat" class="bk-label">
                            {{ __('app.booking_address') }}
                            <span class="bk-optional">({{ __('app.booking_optional') }})</span>
                        </label>
                        <input type="text" id="alamat" name="alamat"
                               class="bk-input"
                               value="{{ old('alamat') }}"
                               maxlength="255">
                        @error('alamat')
                            <span class="bk-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

            </div>{{-- /.bk-col-form --}}

            {{-- ── RIGHT — order summary ── --}}
            <aside class="bk-col-summary">
                <div class="bk-summary-card">
                    <h2 class="bk-card-title">
                        {{ app()->getLocale() === 'id' ? 'Ringkasan Pesanan' : 'Order Summary' }}
                    </h2>

                    {{-- Destination summary row --}}
                    <div class="bk-summary-dest" id="summaryDest">
                        @if($destinasi)
                            @php $foto = $destinasi->foto->first(); @endphp
                            @if($foto)
                                <img src="{{ $foto->url }}" alt="{{ $destinasi->nama_destinasi }}"
                                     class="bk-summary-thumb">
                            @endif
                            <div>
                                <p class="bk-summary-dest-name">{{ $destinasi->nama_destinasi }}</p>
                                <p class="bk-summary-dest-date" id="summaryDate">
                                    {{ app()->getLocale() === 'id' ? 'Belum dipilih' : 'Date not selected' }}
                                </p>
                            </div>
                        @else
                            <div>
                                <p class="bk-summary-dest-name" id="summaryDestName">
                                    {{ app()->getLocale() === 'id' ? 'Belum dipilih' : 'Not selected' }}
                                </p>
                                <p class="bk-summary-dest-date" id="summaryDate">—</p>
                            </div>
                        @endif
                    </div>

                    <div class="bk-summary-divider"></div>

                    {{-- Price breakdown --}}
                    <div class="bk-summary-rows">
                        <div class="bk-summary-row">
                            <span id="summaryQtyLabel">
                                1 ×
                                {{ $destinasi
                                    ? $destinasi->harga_format
                                    : (app()->getLocale() === 'id' ? 'Harga tiket' : 'Ticket price') }}
                            </span>
                            <span id="summarySubtotal">
                                {{ $destinasi ? $destinasi->harga_format : '—' }}
                            </span>
                        </div>
                    </div>

                    <div class="bk-summary-divider"></div>

                    <div class="bk-summary-total">
                        <span>Total</span>
                        <span id="summaryTotal">
                            {{ $destinasi ? $destinasi->harga_format : '—' }}
                        </span>
                    </div>

                    <div class="bk-summary-divider"></div>

                    {{-- Terms checkbox --}}
                    <label class="bk-terms">
                        <input type="checkbox" name="terms" required>
                        <span>
                            {{ app()->getLocale() === 'id'
                                ? 'Saya menyetujui ketentuan kunjungan dan memahami proses pemesanan ini.'
                                : 'I agree to the visit terms and understand this booking process.' }}
                        </span>
                    </label>

                    {{-- Submit --}}
                    <button type="submit" class="bk-submit-btn">
                        {{ app()->getLocale() === 'id' ? 'Ajukan Pemesanan' : 'Submit Booking' }}
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>

                    <a href="javascript:history.back()" class="bk-cancel-link">
                        {{ __('app.booking_cancel_btn') }}
                    </a>
                </div>
            </aside>

        </div>{{-- /.bk-layout --}}
    </form>

</div>
</section>

<script>
(function () {
    @if($destinasi)
    var unitPrice = {{ (float) $destinasi->harga_tiket }};
    @else
    var unitPrice = 0;
    @endif

    function formatRp(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function refresh() {
        var qty = parseInt(document.getElementById('jumlah_tiket').value) || 1;
        if (qty < 1) qty = 1;
        if (qty > 20) qty = 20;

        var subtotal = unitPrice * qty;

        var label = document.getElementById('summaryQtyLabel');
        var sub   = document.getElementById('summarySubtotal');
        var tot   = document.getElementById('summaryTotal');

        if (unitPrice > 0) {
            label.textContent = qty + ' × ' + formatRp(unitPrice);
            sub.textContent   = formatRp(subtotal);
            tot.textContent   = formatRp(subtotal);
        }
    }

    window.changeQty = function (delta) {
        var input = document.getElementById('jumlah_tiket');
        var v = (parseInt(input.value) || 1) + delta;
        v = Math.max(1, Math.min(20, v));
        input.value = v;
        refresh();
    };

    window.updateSummaryQty = function (q) {
        refresh();
    };

    window.updateSummaryDate = function (val) {
        var el = document.getElementById('summaryDate');
        if (!el) return;
        if (!val) { el.textContent = "{{ app()->getLocale() === 'id' ? 'Belum dipilih' : 'Date not selected' }}"; return; }
        var d = new Date(val + 'T00:00:00');
        var opts = { day: 'numeric', month: 'long', year: 'numeric' };
        el.textContent = d.toLocaleDateString('{{ app()->getLocale() === 'id' ? 'id-ID' : 'en-GB' }}', opts);
    };

    window.updateSummaryFromSelect = function (sel) {
        var opt = sel.options[sel.selectedIndex];
        unitPrice = parseFloat(opt.dataset.price) || 0;
        var nameEl = document.getElementById('summaryDestName');
        if (nameEl) nameEl.textContent = opt.dataset.name || '—';
        refresh();
    };

    // Run once to sync state from old() values on validation error return
    refresh();
    var dateInput = document.getElementById('tanggal_kunjungan');
    if (dateInput && dateInput.value) updateSummaryDate(dateInput.value);
})();
</script>
@endsection
