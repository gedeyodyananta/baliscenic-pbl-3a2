@extends('layouts.app')

@section('title', (app()->getLocale() === 'id' ? 'Ketentuan Perjalanan dan Pemesanan' : 'Travel and Booking Terms') . ' | Bali Scenic')
@section('meta_description', app()->getLocale() === 'id'
    ? 'Ketentuan pemesanan tiket destinasi, batas waktu pembayaran, dan penggunaan e-tiket di Bali Scenic.'
    : 'Destination ticket booking terms, payment deadlines, and e-ticket usage on Bali Scenic.')
@section('body_class', 'page-legal page-legal-terms')

@section('content')
<x-legal-article :title="app()->getLocale() === 'id' ? 'Ketentuan Perjalanan & Pemesanan' : 'Travel & Booking Terms'">
    @if(app()->getLocale() === 'id')
        <p class="editorial-lead editorial-prose">Ketentuan ringkas ini menjelaskan alur pemesanan tiket destinasi di Bali Scenic berdasarkan cara kerja sistem saat ini (menunggu persetujuan akhir pengelola).</p>

        <x-editorial-section>
            <x-slot:heading>1. Pemesanan &amp; Pembayaran</x-slot:heading>
            <p>Tiket dipesan untuk tanggal kunjungan dan jumlah pengunjung tertentu. Pembayaran diproses melalui Midtrans Snap dalam batas waktu 24 jam sejak pemesanan dibuat. Pesanan yang melewati batas waktu akan kedaluwarsa secara otomatis.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>2. E-Tiket &amp; Pembatalan</x-slot:heading>
            <p>E-tiket hanya diterbitkan setelah pembayaran terverifikasi oleh sistem. Pesanan dengan status menunggu pembayaran dapat dibatalkan oleh pelanggan sebelum pembayaran diselesaikan.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>3. Voucher Ulasan</x-slot:heading>
            <p>Pelanggan yang menyelesaikan kunjungan terverifikasi dan mengirimkan ulasan destinasi yang disetujui dapat memperoleh voucher diskon 3% sekali pakai sesuai ketentuan masa berlaku pada akun.</p>
        </x-editorial-section>
    @else
        <p class="editorial-lead editorial-prose">These concise terms summarize how destination ticket reservations work in Bali Scenic based on current application behavior (draft pending owner legal approval).</p>

        <x-editorial-section>
            <x-slot:heading>1. Booking &amp; Payment</x-slot:heading>
            <p>Tickets are reserved for a selected destination, visit date, and visitor count. Payments are processed via Midtrans Snap within a 24-hour payment deadline. Unpaid bookings expire automatically once the deadline passes.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>2. E-Tickets &amp; Cancellation</x-slot:heading>
            <p>E-tickets become available only after verified payment confirmation. Awaiting-payment bookings may be cancelled by the customer before payment settles.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>3. Review Vouchers</x-slot:heading>
            <p>Customers with verified completed visits who submit an approved destination review may receive a single-use 3% discount voucher subject to the expiry shown in their account.</p>
        </x-editorial-section>
    @endif
</x-legal-article>
@endsection
