@extends('layouts.app')

@section('title', (app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy') . ' | Bali Scenic')
@section('meta_description', app()->getLocale() === 'id'
    ? 'Ringkasan penggunaan data akun, pemesanan, pembayaran, dan formulir kontak di Bali Scenic.'
    : 'Summary of how Bali Scenic handles account, booking, payment, and contact form data.')
@section('body_class', 'page-legal page-legal-privacy')

@section('content')
<article class="legal-article">
    <div class="legal-article__inner container-page">

        <a href="{{ url()->previous() === url()->current() ? route('home') : url()->previous() }}" class="legal-article__back">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M10 3L5 8l5 5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ __('app.back') }}
        </a>

        <header class="legal-article__header">
            <p class="legal-article__eyebrow">Bali Scenic</p>
            <h1 class="legal-article__title">
                {{ app()->getLocale() === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy' }}
            </h1>
        </header>

        <hr class="legal-article__rule">

        <div class="legal-article__body">
            @if(app()->getLocale() === 'id')
                <p class="legal-article__lead">Ringkasan ini menjelaskan data yang diproses oleh Bali Scenic berdasarkan fungsi aplikasi saat ini (menunggu persetujuan akhir pengelola).</p>

                <h2>1. Data Akun &amp; Pemesanan</h2>
                <p>Nama, alamat email akun, nomor telepon, dan catatan alamat opsional digunakan untuk mengelola reservasi tiket, menerbitkan e-tiket, dan mengirimkan notifikasi terkait pemesanan Anda.</p>

                <h2>2. Pemrosesan Pembayaran</h2>
                <p>Transaksi pembayaran diproses melalui Midtrans Snap. Bali Scenic menyimpan status transaksi, referensi order, dan ID transaksi terverifikasi untuk validasi tiket serta rekonsiliasi.</p>

                <h2>3. Ulasan &amp; Formulir Kontak</h2>
                <p>Ulasan destinasi yang disetujui dapat ditampilkan kepada pengunjung lain, sedangkan masukan situs web dan pesan kontak hanya ditujukan untuk admin yang berwenang.</p>
            @else
                <p class="legal-article__lead">This summary describes the data processed by Bali Scenic based on current application functionality (draft pending owner legal approval).</p>

                <h2>1. Account &amp; Booking Data</h2>
                <p>Your name, account email address, phone number, and optional address are used to manage ticket reservations, issue e-tickets, and send booking-related notifications.</p>

                <h2>2. Payment Processing</h2>
                <p>Payments are processed via Midtrans Snap. Bali Scenic stores transaction statuses, order references, and verified transaction IDs for ticket validation and payment reconciliation.</p>

                <h2>3. Reviews &amp; Contact Messages</h2>
                <p>Approved destination reviews are displayed publicly on destination pages. Website feedback and contact submissions are restricted to authorized administrators.</p>
            @endif
        </div>

    </div>
</article>
@endsection
