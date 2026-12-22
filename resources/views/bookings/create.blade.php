@extends('layouts.app')
@section('title', __('app.booking_create_title') . ' | Bali Scenic')
@section('body_class', 'page-booking page-booking--create')

@section('content')
@php
    use App\Support\Rupiah;

    $destinationImage = $destination?->cardImageUrl();
    $voucherRequested = in_array(old('use_voucher'), [true, 1, '1'], true) || old('voucher_id') !== null;
    $voucherError = $errors->first('use_voucher') ?: $errors->first('voucher_id');
@endphp

<section class="min-h-[calc(100vh-64px)] booking-flow booking-flow--create">
    <div class="container-page box-border max-w-[1200px] px-7 max-[760px]:px-5 max-[520px]:px-4">
        <x-back-link :href="$destination ? route('destinations.show', $destination->slug) : route('destinations.index')">
            {{ $destination ? __('app.back') : __('app.back_to_destinations') }}
        </x-back-link>
        @include('bookings.partials.progress', ['currentStep' => 1])

        <header class="flex items-end justify-between gap-7 mb-8 max-[760px]:items-start max-[760px]:flex-col max-[760px]:gap-4 max-[760px]:mb-7 max-[520px]:mb-6 pb-5 border-b border-[var(--flow-border)]">
            <div class="max-w-[720px]">
                <h1 class="m-0 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[40px]/[46px] max-[760px]:text-[32px]/[37px] font-semibold tracking-[-0.025em]">{{ __('app.booking_create_title') }}</h1>
                <p class="max-w-[640px] mt-[10px] mb-0 text-[var(--flow-muted)] text-[15px]/[1.65] max-[520px]:text-[14px]">
                    {{ app()->getLocale() === 'id'
                        ? 'Pilih destinasi dan tanggal kunjungan. Total akan mengikuti jumlah tiket.'
                        : 'Choose a destination and visit date. The total updates with the number of tickets.' }}
                </p>
            </div>
        </header>

        <form method="POST" action="{{ route('bookings.store') }}" id="bookingForm" data-explicit-submit data-confirm-unsaved @if($errors->any()) data-restored-draft @endif>
            @csrf
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(290px,360px)] max-[900px]:grid-cols-[minmax(0,1fr)_minmax(270px,320px)] max-[760px]:grid-cols-1 items-start gap-[clamp(36px,7vw,92px)] max-[900px]:gap-[30px] max-[760px]:gap-7">
                <div class="min-w-0">
                    <section class="pb-7 mb-[25px] border-b border-[var(--flow-border)]" aria-labelledby="booking-destination-title">
                        <div class="flex items-baseline justify-start gap-[13px] mb-5 text-left">
                            <h2 class="m-0 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold text-left" id="booking-destination-title">{{ app()->getLocale() === 'id' ? 'Destinasi' : 'Destination' }}</h2>
                        </div>

                        @if($destination)
                            <input type="hidden" name="destination_id" value="{{ $destination->id }}" data-price="{{ $destination->ticket_price }}">
                            <div class="flex items-center max-[520px]:items-start gap-[18px] max-[520px]:gap-[13px] min-w-0 p-[18px] max-[520px]:p-[14px] border border-[var(--flow-border)] rounded-[12px] bg-white">
                                @if($destinationImage)
                                    <img src="{{ $destinationImage }}" alt="{{ $destination->localizedName() }}" class="block w-[152px] h-[120px] max-[520px]:w-[112px] max-[520px]:h-[96px] max-[360px]:w-[88px] max-[360px]:h-[88px] flex-none rounded-[8px] object-cover booking-flow__destination-image" width="144" height="112">
                                @endif
                                <div>
                                    <p class="m-0 mb-2 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[24px]/[1.25] max-[520px]:text-[21px] font-semibold [overflow-wrap:anywhere]">{{ $destination->localizedName() }}</p>
                                    <p class="m-0 flex items-center gap-[7px] text-[#414943] text-[14px]/[1.55] max-[520px]:text-[13px]">
                                        <i class="fa-solid fa-location-dot text-[var(--flow-forest)]" aria-hidden="true"></i>
                                        {{ $destination->displayLocation('Bali') }}
                                    </p>
                                    <p class="m-0 mt-[9px] text-[var(--flow-deep-forest)] text-[15px]/[1.55] max-[520px]:text-[13px] font-bold">
                                        {{ $destination->formatted_ticket_price }} {{ __('app.per_person') }}
                                    </p>
                                    @if($ticketDescription = $destination->localizedTicketDescription())
                                        <p class="m-0 mt-[0.375rem] text-[var(--flow-muted)] text-[14px]/[1.55]">{{ $ticketDescription }}</p>
                                    @endif
                                </div>
                            </div>
                        @else
                            @php
                                $selectedDestination = $destinations->firstWhere('id', old('destination_id'));
                                $ticketDescription = $selectedDestination?->localizedTicketDescription();
                            @endphp
                            <x-form.field variant="booking" for="destination_id"
                                          :label="app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Select a destination'"
                                          :required="true"
                                          :error="$errors->first('destination_id')" error-id="destination_id-error">
                                <x-form.select variant="booking" id="destination_id" name="destination_id" required onchange="updateSummaryFromSelect(this)"
                                               aria-invalid="{{ $errors->has('destination_id') ? 'true' : 'false' }}"
                                               aria-describedby="booking-ticket-description{{ $errors->has('destination_id') ? ' destination_id-error' : '' }}">
                                    <option value="">{{ app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination' }}</option>
                                    @foreach($destinations as $d)
                                        <option value="{{ $d->id }}" data-price="{{ $d->ticket_price }}" data-name="{{ $d->localizedName() }}" data-ticket-description="{{ $d->localizedTicketDescription() }}" {{ old('destination_id') == $d->id ? 'selected' : '' }}>
                                            {{ $d->localizedName() }} | {{ $d->formatted_ticket_price }}
                                        </option>
                                    @endforeach
                                </x-form.select>
                                <x-slot:after>
                                    <p id="booking-ticket-description" class="m-0 mt-[0.375rem] text-[var(--flow-muted)] text-[14px]/[1.55]" role="status" @if(!$ticketDescription) hidden @endif>{{ $ticketDescription }}</p>
                                </x-slot:after>
                            </x-form.field>
                        @endif
                    </section>

                    <section class="pb-[26px] mb-[25px] border-b border-[var(--flow-border)] grid grid-cols-[minmax(0,1.35fr)_minmax(170px,0.65fr)] max-[520px]:grid-cols-1 gap-[0_24px] max-[520px]:gap-0" aria-labelledby="booking-visit-title">
                        <div class="col-span-full max-[520px]:col-auto flex items-baseline justify-start gap-[13px] mb-5 text-left">
                            <h2 class="m-0 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold text-left" id="booking-visit-title">{{ app()->getLocale() === 'id' ? 'Detail kunjungan' : 'Visit details' }}</h2>
                        </div>

                        <x-form.field variant="booking" for="visit_date" :label="__('app.booking_visit_date')"
                                      :required="true" :error="$errors->first('visit_date')" error-id="visit_date-error"
                                      class="mb-0">
                            <input type="date" id="visit_date" name="visit_date" class="bk-input" value="{{ old('visit_date') }}" min="{{ \App\Support\BaliTime::today() }}" required onchange="updateSummaryDate(this.value)" aria-invalid="{{ $errors->has('visit_date') ? 'true' : 'false' }}" @if($errors->has('visit_date')) aria-describedby="visit_date-error" @endif>
                        </x-form.field>

                        <x-form.field variant="booking" for="ticket_quantity" :label="__('app.booking_num_tickets')"
                                      :required="true" :error="$errors->first('ticket_quantity')" error-id="ticket_quantity-error"
                                      class="mb-0 max-[520px]:mt-[18px]">
                            <div class="bk-qty-wrap">
                                <button type="button" id="decreaseTicketQuantity" class="bk-qty-btn" onclick="changeQty(-1)" aria-label="{{ app()->getLocale() === 'id' ? 'Kurangi jumlah tiket' : 'Decrease ticket quantity' }}" @disabled((int) old('ticket_quantity', 1) <= 1)>
                                    <span aria-hidden="true">−</span>
                                </button>
                                <input type="number" id="ticket_quantity" name="ticket_quantity" class="bk-qty-input" value="{{ old('ticket_quantity', 1) }}" min="1" max="20" required onchange="updateSummaryQty(parseInt(this.value) || 1)" aria-invalid="{{ $errors->has('ticket_quantity') ? 'true' : 'false' }}" @if($errors->has('ticket_quantity')) aria-describedby="ticket_quantity-error" @endif>
                                <button type="button" id="increaseTicketQuantity" class="bk-qty-btn" onclick="changeQty(1)" aria-label="{{ app()->getLocale() === 'id' ? 'Tambah jumlah tiket' : 'Increase ticket quantity' }}" @disabled((int) old('ticket_quantity', 1) >= 20)>
                                    <span aria-hidden="true">+</span>
                                </button>
                            </div>
                        </x-form.field>
                    </section>

                    <section class="pb-[26px] mb-[25px] border-b border-[var(--flow-border)]" aria-label="{{ __('app.checkout_voucher_title') }}">
                        <label class="booking-flow__voucher flex items-center gap-3 min-h-[48px] py-[10px] px-3 border border-[var(--flow-border)] rounded-[8px] bg-[var(--flow-ivory)] cursor-pointer">
                            <input type="checkbox" id="use_voucher" name="use_voucher" value="1" data-enter-toggle
                                   class="w-[19px] h-[19px] flex-none m-0 accent-[var(--flow-forest)] cursor-pointer"
                                   data-available-count="{{ $availableVoucherCount }}"
                                   aria-labelledby="checkout-voucher-discount"
                                   aria-describedby="checkout-voucher-count{{ $voucherError ? ' voucher-error' : '' }}"
                                   @if($voucherError) aria-invalid="true" @endif
                                   @checked($voucherRequested) @disabled($availableVoucherCount === 0 && !$voucherRequested)>
                            <span class="flex-1 min-w-0">
                                <strong id="checkout-voucher-discount" class="block text-[var(--flow-deep-forest)] text-[14px]/[20px] font-semibold">{{ __('app.checkout_voucher_discount') }}</strong>
                                <span id="checkout-voucher-count" class="text-[var(--flow-muted)] text-[13px]/[20px]">{{ trans_choice('app.checkout_voucher_available', $availableVoucherCount) }}</span>
                            </span>
                            <span class="booking-flow__voucher-status text-[var(--flow-forest)] text-[13px]/[20px] font-semibold" id="checkout-voucher-status" role="status"
                                  @if(!$voucherRequested || $availableVoucherCount === 0) hidden @endif>{{ __('app.checkout_voucher_applied') }}</span>
                        </label>
                        @if($voucherError)
                            <p class="font-sans text-[13px] leading-[1.5] text-[#8b2424]" id="voucher-error" role="alert">{{ $voucherError }}</p>
                        @endif
                    </section>

                    <section class="pb-[26px] mb-0 border-b border-[var(--flow-border)]" aria-labelledby="booking-visitor-title">
                        <div class="flex items-baseline justify-start gap-[13px] mb-5 text-left">
                            <h2 class="m-0 text-[var(--flow-deep-forest)] font-[var(--flow-display)] text-[21px]/[1.3] max-[520px]:text-[20px] font-semibold text-left" id="booking-visitor-title">{{ app()->getLocale() === 'id' ? 'Data pemesan' : 'Booking contact' }}</h2>
                        </div>

                        <x-form.field variant="booking" for="customer_name" :label="__('app.booking_full_name')"
                                      :required="true" :error="$errors->first('customer_name')" error-id="customer_name-error">
                            <x-form.input variant="booking" type="text" id="customer_name" name="customer_name"
                                          :value="old('customer_name', auth()->user()->name)" maxlength="100" autocomplete="name" required
                                          aria-invalid="{{ $errors->has('customer_name') ? 'true' : 'false' }}"
                                          :aria-describedby="$errors->has('customer_name') ? 'customer_name-error' : null" />
                        </x-form.field>

                        <dl class="flex flex-wrap items-baseline gap-[2px_8px] m-0 mb-4 text-[14px]/[20px]">
                            <dt class="font-semibold">{{ __('app.booking_account_email') }}</dt>
                            <dd class="min-w-0 m-0 text-[var(--flow-muted)] [overflow-wrap:anywhere]">{{ auth()->user()->email ?? '—' }}</dd>
                        </dl>
                        @error('account_email')
                            <p class="font-sans text-[13px] leading-[1.5] text-[#8b2424]" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="grid grid-cols-2 max-[540px]:grid-cols-1 items-start gap-5 max-[520px]:gap-[18px]">
                            <x-form.field variant="booking" for="phone" :label="__('app.booking_phone')"
                                          :required="true" :error="$errors->first('phone')" error-id="phone-error" class="mb-0">
                                <x-form.input variant="booking" type="tel" id="phone" name="phone"
                                              :value="old('phone', auth()->user()->phone ?? '')" placeholder="081234567890" autocomplete="tel" inputmode="tel" required
                                              :pattern="\App\Rules\PhoneNumber::PATTERN" :title="__('app.phone_invalid')" :data-phone-error="__('app.phone_invalid')"
                                              aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                                              :aria-describedby="$errors->has('phone') ? 'phone-hint phone-error' : 'phone-hint'" />
                                <p id="phone-hint" class="mt-2 mb-0 text-[13px]/[1.5] text-on-surface-variant">{{ __('app.booking_phone_hint') }}</p>
                            </x-form.field>
                            <x-form.field variant="booking" for="address" :label="__('app.booking_address')"
                                          :optional="'(' . __('app.booking_optional') . ')'"
                                          :error="$errors->first('address')" error-id="address-error" class="mb-0">
                                <x-form.input variant="booking" type="text" id="address" name="address"
                                              :value="old('address')" maxlength="255" autocomplete="street-address"
                                              aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                                              :aria-describedby="$errors->has('address') ? 'address-error' : null" />
                            </x-form.field>
                        </div>
                    </section>
                </div>

                <aside class="booking-flow__summary booking-flow__summary--create sticky top-[84px] max-[760px]:static p-7 max-[760px]:p-6 max-[520px]:p-[22px_18px] border border-white/[0.18] border-t-[3px] border-t-[var(--flow-forest)] rounded-[12px] bg-[var(--flow-forest)] text-white" aria-labelledby="booking-summary-title">
                    <h2 class="m-0 mb-[22px] text-white font-[var(--flow-display)] text-[23px]/[1.3] max-[520px]:text-[20px] font-semibold" id="booking-summary-title">
                        {{ app()->getLocale() === 'id' ? 'Ringkasan pemesanan' : 'Booking summary' }}
                    </h2>

                    <div class="min-w-0 text-left">
                        <p class="m-0 mb-1 text-white text-[15px]/[1.4] font-bold [overflow-wrap:anywhere]" id="summaryDestName">{{ $destination?->localizedName() ?? (app()->getLocale() === 'id' ? 'Belum dipilih' : 'Not selected') }}</p>
                        <p class="m-0 text-[#f4f4ed] text-[13px]/[1.45]" id="summaryDate">{{ app()->getLocale() === 'id' ? 'Tanggal belum dipilih' : 'Date not selected' }}</p>
                    </div>

                    <div class="h-px my-[19px] bg-white/30"></div>
                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-[14px] text-[#f4f4ed] text-[14px]/[1.5]">
                            <span id="summaryQtyLabel" class="min-w-0 [overflow-wrap:anywhere]">
                                1 × {{ $destination?->formatted_ticket_price ?? (app()->getLocale() === 'id' ? 'Harga tiket' : 'Ticket price') }}
                            </span>
                            <span id="summarySubtotal" class="flex-none text-white font-semibold text-right">{{ $destination?->formatted_ticket_price ?? (app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination') }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-[14px] text-[#f4f4ed] text-[14px]/[1.5]" id="summaryDiscountRow" hidden>
                            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.voucher_discount') }} (3%)</span>
                            <span id="summaryDiscount" class="flex-none text-white font-semibold text-right">-{{ Rupiah::format(0) }}</span>
                        </div>
                    </div>
                    <div class="h-px my-[19px] bg-white/30"></div>
                    <div class="flex justify-between items-start gap-3 pt-[2px] text-white text-[15px]">
                        <span class="pt-[5px] text-[14px] font-semibold">Total</span>
                        <span id="summaryTotal" aria-live="polite" class="text-white text-[clamp(27px,2.5vw,32px)]/[1.2] font-bold tabular-nums text-right [overflow-wrap:anywhere]">{{ $destination?->formatted_ticket_price ?? (app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination') }}</span>
                    </div>

                    <div class="h-px my-[19px] bg-white/30"></div>
                    <label class="flex items-start gap-[11px] m-0 mb-[18px] text-[#f4f4ed] text-[13px]/[1.55] cursor-pointer">
                        <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="w-5 h-5 flex-none mt-px accent-[var(--flow-forest)] cursor-pointer">
                        <span>
                            @if(app()->getLocale() === 'id')
                                Saya menyetujui <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline;">ketentuan perjalanan</a> dan <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline;">kebijakan privasi</a> Bali Scenic.
                            @else
                                I agree to Bali Scenic's <a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline;">travel terms</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline;">privacy policy</a>.
                            @endif
                        </span>
                    </label>
                    @error('terms')
                        <p class="mt-[6px] text-[#fecaca] text-[13px]" role="alert">{{ $message }}</p>
                    @enderror

                    <x-button type="submit" variant="checkout">
                        {{ app()->getLocale() === 'id' ? 'Ajukan pemesanan' : 'Submit booking' }}
                    </x-button>
                    <a href="{{ $destination ? route('destinations.show', $destination->slug) : route('destinations.index') }}" class="flex min-h-[44px] items-center justify-center mt-3 text-[#f4f4ed] text-[13px] font-semibold underline underline-offset-[3px] hover:text-white" data-form-back>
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
    var unitPrice = Math.round({{ (float) $destination->ticket_price }});
    @else
    var unitPrice = 0;
    @endif
    var voucherInput = document.getElementById('use_voucher');
    var voucherStatus = document.getElementById('checkout-voucher-status');
    var voucherBasisPoints = {{ \App\Models\Voucher::DISCOUNT_BASIS_POINTS }};

    function formatRp(n) {
        return @json(Rupiah::PREFIX) + Math.round(n).toLocaleString('id-ID');
    }

    function refresh() {
        var input = document.getElementById('ticket_quantity');
        var qty = parseInt(input.value, 10) || 1;
        qty = Math.max(1, Math.min(20, qty));
        input.value = qty;
        document.getElementById('decreaseTicketQuantity').disabled = qty <= 1;
        document.getElementById('increaseTicketQuantity').disabled = qty >= 20;

        var subtotal = unitPrice * qty;
        var voucherApplied = voucherInput.checked && Number(voucherInput.dataset.availableCount) > 0;
        voucherStatus.hidden = !voucherApplied;
        var discount = voucherApplied ? Math.round(subtotal * voucherBasisPoints / 10000) : 0;

        var label = document.getElementById('summaryQtyLabel');
        var sub   = document.getElementById('summarySubtotal');
        var tot   = document.getElementById('summaryTotal');
        var discountRow = document.getElementById('summaryDiscountRow');
        var discountValue = document.getElementById('summaryDiscount');
        if (document.querySelector('[name="destination_id"]').value) {
            label.textContent = qty + ' × ' + formatRp(unitPrice);
            sub.textContent   = formatRp(subtotal);
            tot.textContent   = formatRp(subtotal - discount);
            discountRow.hidden = discount <= 0;
            discountValue.textContent = '-' + formatRp(discount);
        } else {
            label.textContent = @json(app()->getLocale() === 'id' ? 'Harga tiket' : 'Ticket price');
            sub.textContent = tot.textContent = @json(app()->getLocale() === 'id' ? 'Pilih destinasi' : 'Choose a destination');
            discountRow.hidden = true;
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
        unitPrice = Math.round(parseFloat(opt.dataset.price) || 0);
        var nameEl = document.getElementById('summaryDestName');
        if (nameEl) nameEl.textContent = opt.dataset.name || "{{ app()->getLocale() === 'id' ? 'Belum dipilih' : 'Not selected' }}";
        var description = document.getElementById('booking-ticket-description');
        description.textContent = opt.dataset.ticketDescription || '';
        description.hidden = !description.textContent;
        refresh();
    };

    // Restore the calculated summary after Laravel redirects back with old form values.
    voucherInput.addEventListener('change', refresh);
    refresh();
    var dateInput = document.getElementById('visit_date');
    if (dateInput && dateInput.value) updateSummaryDate(dateInput.value);
})();
</script>
@endsection
