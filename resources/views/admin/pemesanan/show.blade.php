@extends('layouts.admin')
@section('title', 'Pemesanan ' . $pemesanan->kode_booking)
@section('page_title', 'Detail Pemesanan')

@section('content')
@include('admin.partials.flash')

<div class="adm-grid-2" style="gap:20px;">
    {{-- Kolom Kiri: Info --}}
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="adm-card" style="padding:24px;">
            <h3 style="margin-top:0;font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--adm-primary);">Informasi Pemesan</h3>
            <p><strong>Kode Booking:</strong> {{ $pemesanan->kode_booking }}</p>
            <p><strong>Nama:</strong> {{ $pemesanan->nama_pemesan }}</p>
            <p><strong>Email:</strong> <a href="mailto:{{ $pemesanan->email }}">{{ $pemesanan->email }}</a></p>
            <p><strong>Telepon:</strong> {{ $pemesanan->no_telepon ?? '-' }}</p>
            <p><strong>Alamat:</strong> {{ $pemesanan->alamat ?? '-' }}</p>
            <p><strong>Akun:</strong> {{ $pemesanan->user?->name ?? '-' }}</p>
        </div>

        <div class="adm-card" style="padding:24px;">
            <h3 style="margin-top:0;font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--adm-primary);">Detail Perjalanan</h3>
            <p><strong>Tour:</strong> {{ $pemesanan->tour?->title ?? $pemesanan->dayTour?->title ?? '-' }}</p>
            <p><strong>Tanggal Kunjungan:</strong> {{ $pemesanan->tanggal_kunjungan->format('d M Y') }}</p>
            <p><strong>Jumlah Tiket:</strong> {{ $pemesanan->jumlah_tiket }}</p>
            <p><strong>Total Bayar:</strong> <strong style="color:var(--adm-primary);font-size:16px;">Rp {{ number_format($pemesanan->total_bayar, 0, ',', '.') }}</strong></p>
            <p><strong>Batas Pembayaran:</strong> {{ $pemesanan->batas_pembayaran?->format('d M Y H:i') ?? '-' }}</p>
            @if($pemesanan->alasan)
                <p><strong>Catatan/Alasan:</strong> {{ $pemesanan->alasan }}</p>
            @endif
        </div>

        {{-- Riwayat Pembayaran --}}
        @if($pemesanan->pembayaran->count())
        <div class="adm-card" style="padding:24px;">
            <h3 style="margin-top:0;font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--adm-primary);">Pembayaran</h3>
            @foreach($pemesanan->pembayaran as $bayar)
            <div style="padding:14px;border:1px solid var(--adm-border);border-radius:8px;margin-bottom:12px;">
                <p style="margin:0 0 4px;font-size:13px;"><strong>Rekening:</strong> {{ $bayar->rekening?->display_name ?? '-' }}</p>
                <p style="margin:0 0 4px;font-size:13px;"><strong>Upload:</strong> {{ $bayar->tanggal_upload?->format('d M Y H:i') ?? '-' }}</p>
                <p style="margin:0 0 4px;font-size:13px;"><strong>Status:</strong> {{ $bayar->status_verifikasi }}</p>
                @if($bayar->alasan_tidak_valid)
                    <p style="margin:0 0 8px;font-size:13px;color:#991b1b;"><strong>Alasan:</strong> {{ $bayar->alasan_tidak_valid }}</p>
                @endif
                @if($bayar->bukti_transfer)
                    <a href="{{ Storage::url($bayar->bukti_transfer) }}" target="_blank" class="adm-btn adm-btn-sm adm-btn-outline" style="margin-bottom:10px;">
                        <i class="fa-solid fa-eye"></i> Lihat Bukti
                    </a>
                @endif

                @if($bayar->status_verifikasi === 'menunggu_valid')
                <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
                    <form method="POST" action="{{ route('admin.pemesanan.verifikasi', $bayar->id_pembayaran) }}">
                        @csrf
                        <input type="hidden" name="aksi" value="valid">
                        <button type="submit" class="adm-btn adm-btn-sm" style="background:#059669;color:white;border:none;">✔ Valid</button>
                    </form>
                    <form method="POST" action="{{ route('admin.pemesanan.verifikasi', $bayar->id_pembayaran) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                        @csrf
                        <input type="hidden" name="aksi" value="tidak_valid">
                        <input type="text" name="alasan_tidak_valid" placeholder="Alasan tidak valid..." class="adm-form-control" style="font-size:12px;padding:6px 10px;width:200px;">
                        <button type="submit" class="adm-btn adm-btn-sm" style="background:#dc2626;color:white;border:none;">✖ Tidak Valid</button>
                    </form>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        {{-- Ulasan --}}
        @if($pemesanan->ulasan)
        <div class="adm-card" style="padding:24px;">
            <h3 style="margin-top:0;font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--adm-primary);">Ulasan</h3>
            <p><strong>Destinasi:</strong> {{ $pemesanan->ulasan->destinasi?->name ?? '-' }}</p>
            <div style="display:flex;gap:3px;margin:4px 0;">
                @for($i=1;$i<=5;$i++)
                    <i class="fa-solid fa-star" style="color:{{ $i <= $pemesanan->ulasan->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                @endfor
            </div>
            <p>{{ $pemesanan->ulasan->komentar ?? '-' }}</p>
            <small>Status: <strong>{{ $pemesanan->ulasan->status_moderasi }}</strong></small>
        </div>
        @endif
    </div>

    {{-- Kolom Kanan: Update Status --}}
    <div>
        <div class="adm-card" style="padding:24px;position:sticky;top:90px;">
            <h3 style="margin-top:0;font-size:14px;text-transform:uppercase;letter-spacing:1px;color:var(--adm-primary);">Update Status</h3>
            <div style="margin-bottom:16px;padding:12px;background:var(--adm-bg);border-radius:8px;text-align:center;">
                <small style="color:var(--adm-text-muted);display:block;margin-bottom:4px;">Status Sekarang</small>
                <strong style="font-size:14px;">{{ \App\Models\Pemesanan::statusLabel($pemesanan->status) }}</strong>
            </div>
            <form method="POST" action="{{ route('admin.pemesanan.status', $pemesanan->id_pemesanan) }}">
                @csrf
                <div class="adm-form-group">
                    <label>Status Baru</label>
                    <select name="status" class="adm-form-control">
                        @foreach(\App\Models\Pemesanan::allStatuses() as $s)
                            <option value="{{ $s }}" @selected($pemesanan->status === $s)>{{ \App\Models\Pemesanan::statusLabel($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-form-group">
                    <label>Alasan / Catatan (opsional)</label>
                    <textarea name="alasan" class="adm-form-control" rows="3">{{ $pemesanan->alasan }}</textarea>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary" style="width:100%;">Simpan</button>
            </form>

            <hr style="margin:20px 0;border-color:var(--adm-border);">
            <a href="{{ route('admin.pemesanan.index') }}" style="font-size:13px;color:var(--adm-primary);">← Kembali ke daftar</a>
        </div>
    </div>
</div>
@endsection
