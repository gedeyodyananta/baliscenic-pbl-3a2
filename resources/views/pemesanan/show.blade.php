@extends('layouts.app')
@section('title', __('app.booking_title') . ' ' . $pemesanan->kode_booking)
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container" style="max-width:800px;padding:48px 24px;">

        @if(session('success'))
            <div class="alert alert-success" style="margin-bottom:20px;">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error" style="margin-bottom:20px;">{{ session('error') }}</div>
        @endif

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 style="font-size:22px;margin:0;">{{ __('app.booking_title') }} {{ $pemesanan->kode_booking }}</h1>
                <small style="color:var(--gray-dark);">{{ __('app.booking_created') }} {{ $pemesanan->created_at->format('d M Y H:i') }}</small>
            </div>
            <span class="badge {{ $pemesanan->statusBadgeClass($pemesanan->status) }}" style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;">
                {{ $pemesanan->statusLabel($pemesanan->status) }}
            </span>
        </div>

        {{-- Detail Pemesanan --}}
        <div class="adm-card" style="padding:24px;margin-bottom:20px;">
            <h3 style="margin-top:0;font-size:15px;text-transform:uppercase;letter-spacing:1px;color:var(--primary);">{{ __('app.booking_detail') }}</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_booker_name') }}</small><p style="margin:2px 0;font-weight:600;">{{ $pemesanan->nama_pemesan }}</p></div>
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_email') }}</small><p style="margin:2px 0;">{{ $pemesanan->email }}</p></div>
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_phone') }}</small><p style="margin:2px 0;">{{ $pemesanan->no_telepon }}</p></div>
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_visit_date') }}</small><p style="margin:2px 0;font-weight:600;">{{ $pemesanan->tanggal_kunjungan->format('d M Y') }}</p></div>
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_num_tickets') }}</small><p style="margin:2px 0;">{{ $pemesanan->jumlah_tiket }}</p></div>
                <div><small style="color:var(--gray-dark);">{{ __('app.booking_total') }}</small><p style="margin:2px 0;font-size:18px;font-weight:700;color:var(--primary);">Rp {{ number_format($pemesanan->total_bayar, 0, ',', '.') }}</p></div>
                @if($pemesanan->tour)
                    <div><small style="color:var(--gray-dark);">{{ __('app.booking_tour') }}</small><p style="margin:2px 0;">{{ $pemesanan->tour->title }}</p></div>
                @elseif($pemesanan->dayTour)
                    <div><small style="color:var(--gray-dark);">{{ __('app.booking_day_tour') }}</small><p style="margin:2px 0;">{{ $pemesanan->dayTour->title }}</p></div>
                @endif
            </div>
            @if($pemesanan->alasan)
                <div style="margin-top:16px;padding:12px;background:#fef2f2;border-radius:8px;border-left:3px solid #ef4444;">
                    <strong style="font-size:12px;">{{ __('app.booking_note') }}:</strong>
                    <p style="margin:4px 0 0;font-size:13px;color:#991b1b;">{{ $pemesanan->alasan }}</p>
                </div>
            @endif
        </div>

        {{-- Batas Pembayaran --}}
        @if($pemesanan->status === 'menunggu_pembayaran' && $pemesanan->batas_pembayaran)
        <div style="padding:14px 18px;background:#fef3cd;border-radius:8px;border-left:3px solid #f59e0b;margin-bottom:20px;">
            <strong style="font-size:13px;color:#92400e;">⏰ {{ __('app.booking_payment_deadline') }}:</strong>
            <span style="font-size:13px;color:#92400e;margin-left:6px;">{{ $pemesanan->batas_pembayaran->format('d M Y H:i') }}</span>
        </div>
        @endif

        {{-- Upload Bukti Bayar --}}
        @if($pemesanan->status === 'menunggu_pembayaran')
        <div class="adm-card" style="padding:24px;margin-bottom:20px;">
            <h3 style="margin-top:0;font-size:15px;text-transform:uppercase;letter-spacing:1px;color:var(--primary);">{{ __('app.booking_upload_proof') }}</h3>

            @if($rekeningAktif->count() > 0)
                <div style="margin-bottom:16px;">
                    <p style="font-size:13px;font-weight:600;margin-bottom:8px;">{{ __('app.booking_transfer_to') }}:</p>
                    @foreach($rekeningAktif as $rek)
                    <div style="padding:12px 16px;background:var(--gray-light);border-radius:8px;margin-bottom:8px;font-size:13px;">
                        @if($rek->jenis === 'qris')
                            <strong>QRIS</strong> — {{ $rek->nama_qris }}
                        @else
                            <strong>{{ $rek->nama_bank }}</strong> — {{ $rek->no_rekening }} a/n {{ $rek->atas_nama }}
                        @endif
                    </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('pemesanan.upload-bukti', $pemesanan->kode_booking) }}" enctype="multipart/form-data">
                    @csrf
                    @if($errors->any())
                        <div class="alert alert-error" style="margin-bottom:12px;">
                            @foreach($errors->all() as $e)<p style="margin:2px 0;font-size:13px;">{{ $e }}</p>@endforeach
                        </div>
                    @endif
                    <div class="adm-form-group">
                        <label>{{ __('app.booking_select_account') }}</label>
                        <select name="id_rekening" class="adm-form-control" required>
                            <option value="">{{ __('app.booking_select_placeholder') }}</option>
                            @foreach($rekeningAktif as $rek)
                                <option value="{{ $rek->id }}">{{ $rek->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label>{{ __('app.booking_proof_file') }}</label>
                        <input type="file" name="bukti_transfer" class="adm-form-control" accept="image/*,.pdf" required>
                    </div>
                    <button type="submit" class="btn btn-gold">{{ __('app.booking_upload_btn') }}</button>
                </form>
            @else
                <p style="color:var(--gray-dark);font-size:13px;">{{ __('app.booking_no_account') }}</p>
            @endif
        </div>
        @endif

        {{-- Riwayat Pembayaran --}}
        @if($pemesanan->pembayaran->count() > 0)
        <div class="adm-card" style="padding:24px;margin-bottom:20px;">
            <h3 style="margin-top:0;font-size:15px;text-transform:uppercase;letter-spacing:1px;color:var(--primary);">{{ __('app.booking_payment_history') }}</h3>
            @foreach($pemesanan->pembayaran as $bayar)
            <div style="padding:12px;border:1px solid var(--border-color);border-radius:8px;margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div>
                        <p style="margin:0;font-size:13px;font-weight:600;">{{ $bayar->rekening?->display_name ?? '-' }}</p>
                        <p style="margin:2px 0;font-size:12px;color:var(--gray-dark);">{{ __('app.booking_uploaded') }}: {{ $bayar->tanggal_upload?->format('d M Y H:i') ?? '-' }}</p>
                    </div>
                    <span style="font-size:11px;font-weight:700;padding:4px 10px;border-radius:12px;
                        background:{{ $bayar->status_verifikasi === 'tidak_valid' ? '#fef2f2' : '#fef3cd' }};
                        color:{{ $bayar->status_verifikasi === 'tidak_valid' ? '#991b1b' : '#92400e' }};">
                        {{ $bayar->status_verifikasi === 'tidak_valid' ? __('app.booking_invalid') : __('app.booking_waiting_verify') }}
                    </span>
                </div>
                @if($bayar->alasan_tidak_valid)
                    <p style="margin:8px 0 0;font-size:12px;color:#991b1b;">{{ __('app.booking_reason') }}: {{ $bayar->alasan_tidak_valid }}</p>
                @endif
                @if($bayar->bukti_transfer)
                    <a href="{{ Storage::url($bayar->bukti_transfer) }}" target="_blank" style="font-size:12px;color:var(--accent);display:inline-block;margin-top:6px;">
                        <i class="fa-solid fa-file-image"></i> {{ __('app.booking_view_proof') }}
                    </a>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        {{-- Ulasan --}}
        @if($pemesanan->boleUlasan())
        <div class="adm-card" style="padding:24px;margin-bottom:20px;border-left:4px solid var(--accent);">
            <h3 style="margin-top:0;font-size:15px;color:var(--primary);">{{ __('app.booking_share_experience') }}</h3>
            <p style="font-size:13px;color:var(--gray-dark);">{{ __('app.booking_completed_text') }}</p>
            <a href="{{ route('ulasan.create', ['kode_booking' => $pemesanan->kode_booking]) }}" class="btn btn-gold" style="margin-top:8px;">{{ __('app.booking_write_review') }}</a>
        </div>
        @elseif($pemesanan->ulasan)
        <div class="adm-card" style="padding:24px;margin-bottom:20px;border-left:4px solid #22c55e;">
            <h3 style="margin-top:0;font-size:15px;color:var(--primary);">{{ __('app.booking_your_review') }}</h3>
            <div style="display:flex;gap:4px;margin-bottom:6px;">
                @for($i=1;$i<=5;$i++)
                    <i class="fa-solid fa-star" style="color:{{ $i <= $pemesanan->ulasan->rating ? '#f59e0b' : '#d1d5db' }};font-size:14px;"></i>
                @endfor
            </div>
            <p style="font-size:13px;color:var(--gray-dark);">{{ $pemesanan->ulasan->komentar ?? '-' }}</p>
            <small style="font-size:11px;color:var(--gray-dark);">{{ __('app.booking_review_status') }}: {{ $pemesanan->ulasan->status_moderasi === 'disetujui' ? __('app.booking_review_approved') : __('app.booking_review_waiting') }}</small>
        </div>
        @endif

        <a href="{{ route('profile.pemesanan') }}" style="font-size:13px;color:var(--primary);">{{ __('app.booking_back_to_list') }}</a>
    </div>
</section>
@endsection
