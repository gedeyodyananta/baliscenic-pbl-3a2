@extends('layouts.app')

@section('title', (app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy') . ' | Bali Scenic')
@section('meta_description', app()->getLocale() === 'id'
    ? 'Ringkasan penggunaan data akun, pemesanan, pembayaran, dan formulir kontak di Bali Scenic.'
    : 'Summary of how Bali Scenic handles account, booking, payment, and contact form data.')
@section('body_class', 'page-legal-privacy')

@section('content')
<section class="container" style="max-width: 780px; padding-block: 112px 84px;">
    <p style="font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--bs-primary);">
        Bali Scenic
    </p>
    <h1 style="font-family: var(--font-serif); font-size: clamp(34px, 5vw, 48px); line-height: 1.1; margin: 8px 0 20px; color: var(--bs-primary-dark);">
        {{ app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy' }}
    </h1>

    @if(app()->getLocale() === 'id')
        <div style="display: grid; gap: 18px; line-height: 1.75; color: var(--bs-on-surface);">
            <p>Ringkasan ini menjelaskan data yang diproses oleh Bali Scenic berdasarkan fungsi aplikasi saat ini (menunggu persetujuan akhir pengelola):</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">1. Data Akun &amp; Pemesanan</h2>
            <p>Nama, alamat email akun, nomor telepon, dan catatan alamat opsional digunakan untuk mengelola reservasi tiket, menerbitkan e-tiket, dan mengirimkan notifikasi terkait pemesanan Anda.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">2. Pemrosesan Pembayaran</h2>
            <p>Transaksi pembayaran diproses melalui Midtrans Snap. Bali Scenic menyimpan status transaksi, referensi order, dan ID transaksi terverifikasi untuk validasi tiket serta rekonsiliasi.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">3. Ulasan &amp; Formulir Kontak</h2>
            <p>Ulasan destinasi yang disetujui dapat ditampilkan kepada pengunjung lain, sedangkan masukan situs web dan pesan kontak hanya ditujukan untuk admin yang berwenang.</p>
        </div>
    @else
        <div style="display: grid; gap: 18px; line-height: 1.75; color: var(--bs-on-surface);">
            <p>This summary describes the data processed by Bali Scenic based on current application functionality (draft pending owner legal approval):</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">1. Account &amp; Booking Data</h2>
            <p>Your name, account email address, phone number, and optional address are used to manage ticket reservations, issue e-tickets, and send booking-related notifications.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">2. Payment Processing</h2>
            <p>Payments are processed via Midtrans Snap. Bali Scenic stores transaction statuses, order references, and verified transaction IDs for ticket validation and payment reconciliation.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">3. Reviews &amp; Contact Messages</h2>
            <p>Approved destination reviews are displayed publicly on destination pages, whereas website feedback and contact submissions are restricted to authorized administrators.</p>
        </div>
    @endif
</section>
@endsection
