@extends('layouts.app')
@section('title', __('app.booking_create_title'))
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container" style="max-width:720px;padding:48px 24px;">
        <h1 style="font-size:24px;margin-bottom:4px;">{{ __('app.booking_create_title') }}</h1>
        @if($tour)
            <p style="color:var(--gray-dark);margin-bottom:24px;">{{ __('app.booking_tour') }}: <strong>{{ $tour->title }}</strong></p>
        @elseif($dayTour)
            <p style="color:var(--gray-dark);margin-bottom:24px;">{{ __('app.booking_day_tour') }}: <strong>{{ $dayTour->title }}</strong></p>
        @endif

        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:20px;">
                <ul style="margin:0;padding-left:18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('pemesanan.store') }}" class="adm-form">
            @csrf
            @if($tour)    <input type="hidden" name="tour_id"     value="{{ $tour->id }}"> @endif
            @if($dayTour) <input type="hidden" name="day_tour_id" value="{{ $dayTour->id }}"> @endif

            <div class="adm-form-group">
                <label>{{ __('app.booking_full_name') }} <span style="color:red">*</span></label>
                <input type="text" name="nama_pemesan" class="adm-form-control" value="{{ old('nama_pemesan', auth()->user()->name) }}" required>
            </div>
            <div class="adm-form-group">
                <label>{{ __('app.booking_address') }}</label>
                <input type="text" name="alamat" class="adm-form-control" value="{{ old('alamat') }}">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="adm-form-group">
                    <label>{{ __('app.booking_phone') }} <span style="color:red">*</span></label>
                    <input type="text" name="no_telepon" class="adm-form-control" value="{{ old('no_telepon', auth()->user()->phone) }}" required>
                </div>
                <div class="adm-form-group">
                    <label>{{ __('app.booking_email') }} <span style="color:red">*</span></label>
                    <input type="email" name="email" class="adm-form-control" value="{{ old('email', auth()->user()->email) }}" required>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="adm-form-group">
                    <label>{{ __('app.booking_visit_date') }} <span style="color:red">*</span></label>
                    <input type="date" name="tanggal_kunjungan" class="adm-form-control" value="{{ old('tanggal_kunjungan') }}" min="{{ date('Y-m-d') }}" required>
                </div>
                <div class="adm-form-group">
                    <label>{{ __('app.booking_num_tickets') }} <span style="color:red">*</span></label>
                    <input type="number" name="jumlah_tiket" class="adm-form-control" value="{{ old('jumlah_tiket', 1) }}" min="1" max="100" required>
                </div>
            </div>

            <div style="margin-top:8px;padding:16px;background:var(--gray-light);border-radius:8px;">
                <small style="color:var(--gray-dark);">{{ __('app.booking_waiting_note') }}</small>
            </div>

            <div style="margin-top:24px;display:flex;gap:12px;">
                <button type="submit" class="btn btn-gold">{{ __('app.booking_submit') }}</button>
                <a href="javascript:history.back()" class="btn btn-outline">{{ __('app.booking_cancel_btn') }}</a>
            </div>
        </form>
    </div>
</section>
@endsection
