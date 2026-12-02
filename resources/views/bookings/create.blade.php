@extends('layouts.app')
@section('title', __('app.booking_create_title') . ' | Bali Scenic')
@section('body_class', 'page-booking page-booking--create')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
<link rel="stylesheet" href="{{ asset('css/booking-flow.css') }}?v={{ filemtime(public_path('css/booking-flow.css')) }}">
@endsection

@section('content')
@php $destinationImage = $destination?->cardImageUrl(); @endphp

<section class="usr-section booking-flow booking-flow--create">
    <div class="container-page booking-flow__container">
        @include('bookings.partials.progress', ['currentStep' => 1])

        <header class="booking-flow__heading">
            <div class="booking-flow__heading-copy">
                <p class="booking-flow__kicker">{{ app()->getLocale() === 'id' ? 'Pemesanan tiket' : 'Ticket booking' }}</p>
                <h1>{{ __('app.booking_create_title') }}</h1>
                <p class="booking-flow__intro">
                    {{ app()->getLocale() === 'id'
                        ? 'Pilih destinasi dan tanggal kunjungan. Total akan mengikuti jumlah tiket.'
                        : 'Choose a destination and visit date. The total updates with the number of tickets.' }}
                </p>
            </div>
        </header>

        <form method="POST" action="{{ route('bookings.store') }}" id="bookingForm">
            @csrf
            <div class="booking-flow__layout">
                <div class="booking-flow__form">
                    <section class="booking-flow__section booking-flow__section--destination" aria-labelledby="booking-destination-title">
                        <div class="booking-flow__section-heading">
                            <h2 id="booking-destination-title">{{ app()->getLocale() === 'id' ? 'Destinasi' : 'Destination' }}</h2>
                        </div>

                        @if($destination)
                            <input type="hidden" name="destination_id" value="{{ $destination->id }}" data-price="{{ $destination->ticket_price }}">
                            <div class="booking-flow__destination">
                                @if($destinationImage)
                                    <img src="{{ $destinationImage }}" alt="{{ $destination->localizedName() }}" class="booking-flow__destination-image" width="144" height="112">
                                @endif
                                <div>
                                    <p class="booking-flow__destination-name">{{ $destination->localizedName() }}</p>
                                    <p class="booking-flow__destination-location">
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        {{ $destination->location ?? 'Bali' }}, Indonesia
                                    </p>
                                    <p class="booking-flow__destination-price">
                                        Rp{{ number_format($destination->ticket_price, 0, ',', '.') }}
                                        / {{ app()->getLocale() === 'id' ? 'tiket' : 'ticket' }}
                                    </p>
                                </div>
                            </div>
                        @else
                            <div class="bk-field">
                                <label for="destination_id" class="bk-label">
                                    {{ app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Select a destination' }}
                                    <span class="bk-required">*</span>
                                </label>
                                <select id="destination_id" name="destination_id" class="bk-input" required onchange="updateSummaryFromSelect(this)" aria-invalid="{{ $errors->has('destination_id') ? 'true' : 'false' }}" @if($errors->has('destination_id')) aria-describedby="destination_id-error" @endif>
                                    <option value="">{{ app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination' }}</option>
                                    @foreach($destinations as $d)
                                        <option value="{{ $d->id }}" data-price="{{ $d->ticket_price }}" data-name="{{ $d->localizedName() }}" {{ old('destination_id') == $d->id ? 'selected' : '' }}>
                                            {{ $d->localizedName() }} | Rp{{ number_format($d->ticket_price, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('destination_id')
                                    <span class="bk-error" id="destination_id-error">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif
                    </section>

                    <section class="booking-flow__section booking-flow__section--visit" aria-labelledby="booking-visit-title">
                        <div class="booking-flow__section-heading">
                            <h2 id="booking-visit-title">{{ app()->getLocale() === 'id' ? 'Detail kunjungan' : 'Visit details' }}</h2>
                        </div>

                        <div class="bk-field">
                            <label for="visit_date" class="bk-label">
                                {{ __('app.booking_visit_date') }} <span class="bk-required">*</span>
                            </label>
                            <input type="date" id="visit_date" name="visit_date" class="bk-input" value="{{ old('visit_date') }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required onchange="updateSummaryDate(this.value)" aria-invalid="{{ $errors->has('visit_date') ? 'true' : 'false' }}" @if($errors->has('visit_date')) aria-describedby="visit_date-error" @endif>
                            @error('visit_date')
                                <span class="bk-error" id="visit_date-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="bk-field">
                            <label for="ticket_quantity" class="bk-label">
                                {{ __('app.booking_num_tickets') }} <span class="bk-required">*</span>
                            </label>
                            <div class="bk-qty-wrap">
                                <button type="button" id="decreaseTicketQuantity" class="bk-qty-btn" onclick="changeQty(-1)" aria-label="{{ app()->getLocale() === 'id' ? 'Kurangi jumlah tiket' : 'Decrease ticket quantity' }}" @disabled((int) old('ticket_quantity', 1) <= 1)>
                                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                </button>
                                <input type="number" id="ticket_quantity" name="ticket_quantity" class="bk-qty-input" value="{{ old('ticket_quantity', 1) }}" min="1" max="20" required onchange="updateSummaryQty(parseInt(this.value) || 1)" aria-invalid="{{ $errors->has('ticket_quantity') ? 'true' : 'false' }}" @if($errors->has('ticket_quantity')) aria-describedby="ticket_quantity-error" @endif>
                                <button type="button" id="increaseTicketQuantity" class="bk-qty-btn" onclick="changeQty(1)" aria-label="{{ app()->getLocale() === 'id' ? 'Tambah jumlah tiket' : 'Increase ticket quantity' }}" @disabled((int) old('ticket_quantity', 1) >= 20)>
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('ticket_quantity')
                                <span class="bk-error" id="ticket_quantity-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </section>

                    <section class="booking-flow__section" aria-labelledby="booking-voucher-title">
                        <div class="booking-flow__section-heading">
                            <h2 id="booking-voucher-title">{{ __('app.checkout_voucher_title') }}</h2>
                        </div>
                        <div class="bk-field">
                            <label for="voucher_id" class="bk-label">{{ __('app.checkout_voucher_label') }}</label>
                            <select id="voucher_id" name="voucher_id" class="bk-input" onchange="updateVoucher(this)" aria-describedby="voucher-help" aria-invalid="{{ $errors->has('voucher_id') ? 'true' : 'false' }}">
                                <option value="">{{ __('app.checkout_voucher_none') }}</option>
                                @foreach($availableVouchers as $voucher)
                                    <option value="{{ $voucher->id }}" data-discount-basis-points="{{ $voucher->discount_basis_points }}" @selected((string) old('voucher_id') === (string) $voucher->id)>
                                        {{ $voucher->code }} - 3% - {{ __('app.voucher_expires') }} {{ $voucher->expires_at->translatedFormat('d M Y') }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="bk-optional" id="voucher-help">{{ __('app.checkout_voucher_help') }}</span>
                            @error('voucher_id')<span class="bk-error">{{ $message }}</span>@enderror
                        </div>
                    </section>

                    <section class="booking-flow__section booking-flow__section--visitor" aria-labelledby="booking-visitor-title">
                        <div class="booking-flow__section-heading">
                            <h2 id="booking-visitor-title">{{ app()->getLocale() === 'id' ? 'Data pemesan' : 'Visitor details' }}</h2>
                        </div>

                        <div class="bk-field">
                            <label for="customer_name" class="bk-label">
                                {{ __('app.booking_full_name') }} <span class="bk-required">*</span>
                            </label>
                            <input type="text" id="customer_name" name="customer_name" class="bk-input" value="{{ old('customer_name', auth()->user()->name) }}" maxlength="100" autocomplete="name" required aria-invalid="{{ $errors->has('customer_name') ? 'true' : 'false' }}" @if($errors->has('customer_name')) aria-describedby="customer_name-error" @endif>
                            @error('customer_name')
                                <span class="bk-error" id="customer_name-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="bk-row">
                            <div class="bk-field">
                                <label for="email" class="bk-label">
                                    {{ __('app.booking_email') }} <span class="bk-required">*</span>
                                </label>
                                <input type="email" id="email" name="email" class="bk-input" value="{{ old('email', auth()->user()->email) }}" maxlength="100" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if($errors->has('email')) aria-describedby="email-error" @endif>
                                @error('email')
                                    <span class="bk-error" id="email-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="bk-field">
                                <label for="phone" class="bk-label">
                                    {{ __('app.booking_phone') }} <span class="bk-required">*</span>
                                </label>
                                <input type="tel" id="phone" name="phone" class="bk-input" value="{{ old('phone', auth()->user()->phone ?? '') }}" maxlength="20" autocomplete="tel" inputmode="tel" required aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" @if($errors->has('phone')) aria-describedby="phone-error" @endif>
                                @error('phone')
                                    <span class="bk-error" id="phone-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="bk-field">
                            <label for="address" class="bk-label">
                                {{ __('app.booking_address') }}
                                <span class="bk-optional">({{ __('app.booking_optional') }})</span>
                            </label>
                            <input type="text" id="address" name="address" class="bk-input" value="{{ old('address') }}" maxlength="255" autocomplete="street-address" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}" @if($errors->has('address')) aria-describedby="address-error" @endif>
                            @error('address')
                                <span class="bk-error" id="address-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </section>
                </div>

                <aside class="booking-flow__summary booking-flow__summary--create" aria-labelledby="booking-summary-title">
                    <h2 class="booking-flow__summary-title" id="booking-summary-title">
                        {{ app()->getLocale() === 'id' ? 'Ringkasan pesanan' : 'Order summary' }}
                    </h2>

                    <div class="booking-flow__summary-place">
                        <p class="bk-summary-dest-name" id="summaryDestName">{{ $destination?->localizedName() ?? (app()->getLocale() === 'id' ? 'Belum dipilih' : 'Not selected') }}</p>
                        <p class="bk-summary-dest-date" id="summaryDate">{{ app()->getLocale() === 'id' ? 'Tanggal belum dipilih' : 'Date not selected' }}</p>
                    </div>

                    <div class="bk-summary-divider"></div>
                    <div class="bk-summary-rows">
                        <div class="bk-summary-row">
                            <span id="summaryQtyLabel">
                                1 × {{ $destination ? 'Rp' . number_format($destination->ticket_price, 0, ',', '.') : (app()->getLocale() === 'id' ? 'Harga tiket' : 'Ticket price') }}
                            </span>
                            <span id="summarySubtotal">{{ $destination ? 'Rp' . number_format($destination->ticket_price, 0, ',', '.') : (app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination') }}</span>
                        </div>
                        <div class="bk-summary-row" id="summaryDiscountRow" hidden>
                            <span>{{ __('app.voucher_discount') }} (3%)</span>
                            <span id="summaryDiscount">-Rp0</span>
                        </div>
                    </div>
                    <div class="bk-summary-divider"></div>
                    <div class="bk-summary-total">
                        <span>Total</span>
                        <span id="summaryTotal">{{ $destination ? 'Rp' . number_format($destination->ticket_price, 0, ',', '.') : (app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination') }}</span>
                    </div>

                    <div class="bk-summary-divider"></div>
                    <label class="booking-flow__terms">
                        <input type="checkbox" name="terms" required>
                        <span>{{ app()->getLocale() === 'id'
                            ? 'Saya menyetujui ketentuan kunjungan dan memahami proses pemesanan ini.'
                            : 'I agree to the visit terms and understand this booking process.' }}</span>
                    </label>

                    <button type="submit" class="bk-submit-btn">
                        {{ app()->getLocale() === 'id' ? 'Ajukan pemesanan' : 'Submit booking' }}
                    </button>
                    <a href="{{ $destination ? route('destinations.show', $destination->slug) : route('destinations.index') }}" class="booking-flow__cancel-link">
                        {{ __('app.booking_cancel_btn') }}
                    </a>
                </aside>
            </div>
        </form>
    </div>
</section>
@endsection

@section('scripts')
<script>
(function () {
    @if($destination)
    var unitPrice = {{ (float) $destination->ticket_price }};
    @else
    var unitPrice = 0;
    @endif
    var discountBasisPoints = 0;

    function formatRp(n) {
        return 'Rp' + Math.round(n).toLocaleString('id-ID');
    }

    function refresh() {
        var input = document.getElementById('ticket_quantity');
        var qty = parseInt(input.value, 10) || 1;
        qty = Math.max(1, Math.min(20, qty));
        input.value = qty;
        document.getElementById('decreaseTicketQuantity').disabled = qty <= 1;
        document.getElementById('increaseTicketQuantity').disabled = qty >= 20;

        var subtotal = unitPrice * qty;
        var discount = Math.round(subtotal * discountBasisPoints / 10000);

        var label = document.getElementById('summaryQtyLabel');
        var sub   = document.getElementById('summarySubtotal');
        var tot   = document.getElementById('summaryTotal');

        if (unitPrice > 0) {
            label.textContent = qty + ' × ' + formatRp(unitPrice);
            sub.textContent   = formatRp(subtotal);
            tot.textContent   = formatRp(subtotal - discount);
            var discountRow = document.getElementById('summaryDiscountRow');
            var discountValue = document.getElementById('summaryDiscount');
            discountRow.hidden = discount <= 0;
            discountValue.textContent = '-' + formatRp(discount);
        }
    }

    window.changeQty = function (delta) {
        var input = document.getElementById('ticket_quantity');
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
        if (!val) { el.textContent = "{{ app()->getLocale() === 'id' ? 'Tanggal belum dipilih' : 'Date not selected' }}"; return; }
        var d = new Date(val + 'T00:00:00');
        var opts = { day: 'numeric', month: 'long', year: 'numeric' };
        el.textContent = d.toLocaleDateString('{{ app()->getLocale() === 'id' ? 'id-ID' : 'en-GB' }}', opts);
    };

    window.updateSummaryFromSelect = function (sel) {
        var opt = sel.options[sel.selectedIndex];
        unitPrice = parseFloat(opt.dataset.price) || 0;
        var nameEl = document.getElementById('summaryDestName');
        if (nameEl) nameEl.textContent = opt.dataset.name || "{{ app()->getLocale() === 'id' ? 'Belum dipilih' : 'Not selected' }}";
        refresh();
    };

    window.updateVoucher = function (select) {
        var option = select.options[select.selectedIndex];
        discountBasisPoints = parseInt(option.dataset.discountBasisPoints, 10) || 0;
        refresh();
    };

    // Restore the calculated summary after Laravel redirects back with old form values.
    refresh();
    var voucherInput = document.getElementById('voucher_id');
    if (voucherInput) updateVoucher(voucherInput);
    var dateInput = document.getElementById('visit_date');
    if (dateInput && dateInput.value) updateSummaryDate(dateInput.value);
})();
</script>
@endsection
