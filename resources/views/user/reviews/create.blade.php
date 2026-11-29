@extends('layouts.app')
@section('title', 'Tulis Ulasan')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container" style="max-width:640px;padding:48px 24px;">
        <h1 style="font-size:22px;margin-bottom:4px;">Tulis Ulasan</h1>

        @if(!$booking && $reviewableBookings->isEmpty())
            <div class="alert alert-error">Pemesanan tidak ditemukan atau belum selesai.</div>
        @else
        <p style="color:var(--gray-dark);margin-bottom:24px;">
            @if($booking)
                Pemesanan: <strong>{{ $booking->booking_code }}</strong> — {{ $booking->destination?->name ?? '-' }}
            @else
                Pilih pemesanan destinasi yang ingin Anda ulas.
            @endif
        </p>

        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach($errors->all() as $e)<p style="margin:2px 0;font-size:13px;">{{ $e }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('reviews.store') }}">
            @csrf
            @if($booking)
                <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            @else
                <div class="adm-form-group">
                    <label for="booking_id">Pemesanan <span style="color:red">*</span></label>
                    <select id="booking_id" name="booking_id" class="adm-form-control" required>
                        <option value="">-- Pilih pemesanan --</option>
                        @foreach($reviewableBookings as $reviewableBooking)
                            <option value="{{ $reviewableBooking->id }}" @selected(old('booking_id') == $reviewableBooking->id)>
                                {{ $reviewableBooking->booking_code }} — {{ $reviewableBooking->destination?->name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="adm-form-group">
                <label>Rating <span style="color:red">*</span></label>
                <div style="display:flex;gap:8px;margin-top:4px;">
                    @for($i=1;$i<=5;$i++)
                    <label style="cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;">
                        <input type="radio" name="rating" value="{{ $i }}" {{ old('rating')==$i ? 'checked' : '' }} style="display:none;" required>
                        <i class="fa-solid fa-star" style="font-size:28px;color:{{ old('rating') >= $i ? '#f59e0b' : '#d1d5db' }};" data-star="{{ $i }}"></i>
                        <small>{{ $i }}</small>
                    </label>
                    @endfor
                </div>
            </div>

            <div class="adm-form-group">
                <label>Komentar</label>
                <textarea name="comment" class="adm-form-control" rows="4" placeholder="Ceritakan pengalaman Anda..." style="resize:vertical;">{{ old('comment') }}</textarea>
            </div>

            <div style="margin-top:24px;display:flex;gap:12px;">
                <button type="submit" class="btn btn-gold">Kirim Ulasan</button>
                <a href="{{ route('profile.bookings') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
        @endif
    </div>
</section>

<script>
// Star rating interaktif
document.querySelectorAll('input[name="rating"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const val = parseInt(this.value);
        document.querySelectorAll('[data-star]').forEach(star => {
            star.style.color = parseInt(star.dataset.star) <= val ? '#f59e0b' : '#d1d5db';
        });
    });
});
document.querySelectorAll('[data-star]').forEach(star => {
    star.addEventListener('click', function() {
        const val = parseInt(this.dataset.star);
        const radio = document.querySelector(`input[name="rating"][value="${val}"]`);
        if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
    });
});
</script>
@endsection
