@extends('layouts.app')

@section('title', (app()->getLocale() === 'id' ? 'Ketentuan Perjalanan dan Pemesanan' : 'Travel and Booking Terms') . ' | Bali Scenic')
@section('meta_description', app()->getLocale() === 'id'
    ? 'Ketentuan pemesanan tiket destinasi, batas waktu pembayaran, dan penggunaan e-tiket di Bali Scenic.'
    : 'Destination ticket booking terms, payment deadlines, and e-ticket usage on Bali Scenic.')
@section('body_class', 'page-legal-terms')

@section('content')
<section class="container" style="max-width: 780px; padding-block: 112px 84px;">
    <p style="font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--bs-primary);">
        Bali Scenic
    </p>
    <h1 style="font-family: var(--font-serif); font-size: clamp(34px, 5vw, 48px); line-height: 1.1; margin: 8px 0 20px; color: var(--bs-primary-dark);">
        {{ app()->getLocale() === 'id' ? 'Ketentuan Perjalanan & Pemesanan' : 'Travel & Booking Terms' }}
    </h1>

    @if(app()->getLocale() === 'id')
        <div style="display: grid; gap: 18px; line-height: 1.75; color: var(--bs-on-surface);">
            <p>Ketentuan ringkas ini menjelaskan alur pemesanan tiket destinasi di Bali Scenic berdasarkan cara kerja sistem saat ini (menunggu persetujuan akhir pengelola):</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">1. Pemesanan &amp; Pembayaran</h2>
            <p>Tiket dipesan untuk tanggal kunjungan dan jumlah pengunjung tertentu. Pembayaran diproses melalui Midtrans Snap dalam batas waktu 24 jam sejak pemesanan dibuat. Pesanan yang melewati batas waktu akan kedaluwarsa secara otomatis.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">2. E-Tiket &amp; Pembatalan</h2>
            <p>E-tiket hanya diterbitkan setelah pembayaran terverifikasi oleh sistem. Pesanan dengan status menunggu pembayaran dapat dibatalkan oleh pelanggan sebelum pembayaran diselesaikan.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">3. Voucher Ulasan</h2>
            <p>Pelanggan yang menyelesaikan kunjungan terverifikasi dan mengirimkan ulasan destinasi yang disetujui dapat memperoleh voucher diskon 3% sekali pakai sesuai ketentuan masa berlaku pada akun.</p>
        </div>
    @else
        <div style="display: grid; gap: 18px; line-height: 1.75; color: var(--bs-on-surface);">
            <p>These concise terms summarize how destination ticket reservations work in Bali Scenic based on current application behavior (draft pending owner legal approval):</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">1. Booking &amp; Payment</h2>
            <p>Tickets are reserved for a selected destination, visit date, and visitor count. Payments are processed via Midtrans Snap within a 24-hour payment deadline. Unpaid bookings expire automatically once the deadline passes.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">2. E-Tickets &amp; Cancellation</h2>
            <p>E-tickets become available only after verified payment confirmation. Awaiting-payment bookings may be cancelled by the customer before payment settles.</p>
            <h2 style="font-family: var(--font-serif); font-size: 24px; margin: 12px 0 4px;">3. Review Vouchers</h2>
            <p>Customers with verified completed visits who submit an approved destination review may receive a single-use 3% discount voucher subject to the expiry shown in their account.</p>
        </div>
    @endif
</section>
@endsection
