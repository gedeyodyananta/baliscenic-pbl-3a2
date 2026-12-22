@extends('layouts.app')

@section('title', (app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy') . ' | Bali Scenic')
@section('meta_description', app()->getLocale() === 'id'
    ? 'Ringkasan penggunaan data akun, pemesanan, pembayaran, dan formulir kontak di Bali Scenic.'
    : 'Summary of how Bali Scenic handles account, booking, payment, and contact form data.')
@section('body_class', 'page-legal page-legal-privacy')

@section('content')
<x-legal-article :title="app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy'">
    @if(app()->getLocale() === 'id')
        <p class="editorial-lead editorial-prose">Ringkasan ini menjelaskan data yang diproses oleh Bali Scenic berdasarkan fungsi aplikasi saat ini (menunggu persetujuan akhir pengelola).</p>

        <x-editorial-section>
            <x-slot:heading>1. Data Akun &amp; Pemesanan</x-slot:heading>
            <p>Nama, alamat email akun, nomor telepon, dan catatan alamat opsional digunakan untuk mengelola reservasi tiket, menerbitkan e-tiket, dan mengirimkan notifikasi terkait pemesanan Anda.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>2. Pemrosesan Pembayaran</x-slot:heading>
            <p>Transaksi pembayaran diproses melalui Midtrans Snap. Bali Scenic menyimpan status transaksi, referensi order, dan ID transaksi terverifikasi untuk validasi tiket serta rekonsiliasi.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>3. Ulasan &amp; Formulir Kontak</x-slot:heading>
            <p>Ulasan destinasi yang disetujui dapat ditampilkan kepada pengunjung lain, sedangkan masukan situs web dan pesan kontak hanya ditujukan untuk admin yang berwenang.</p>
        </x-editorial-section>
    @else
        <p class="editorial-lead editorial-prose">This summary describes the data processed by Bali Scenic based on current application functionality (draft pending owner legal approval).</p>

        <x-editorial-section>
            <x-slot:heading>1. Account &amp; Booking Data</x-slot:heading>
            <p>Your name, account email address, phone number, and optional address are used to manage ticket reservations, issue e-tickets, and send booking-related notifications.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>2. Payment Processing</x-slot:heading>
            <p>Payments are processed via Midtrans Snap. Bali Scenic stores transaction statuses, order references, and verified transaction IDs for ticket validation and payment reconciliation.</p>
        </x-editorial-section>

        <x-editorial-section>
            <x-slot:heading>3. Reviews &amp; Contact Messages</x-slot:heading>
            <p>Approved destination reviews are displayed publicly on destination pages. Website feedback and contact submissions are restricted to authorized administrators.</p>
        </x-editorial-section>
    @endif
</x-legal-article>
@endsection
