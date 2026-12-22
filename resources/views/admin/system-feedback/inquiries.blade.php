@extends('layouts.admin')
@section('title', 'Pesan Kontak')
@section('page_title', 'Pesan Kontak')

@section('content')
    <section class="rv-panel sf-panel" aria-labelledby="contact-inquiry-title">
        <h2 id="contact-inquiry-title">Pesan Kontak</h2>
        <nav class="sf-status" aria-label="Filter pesan kontak">
            <a class="adm-btn adm-btn-outline" href="{{ route('admin.system-feedback.index') }}">Masukan Situs</a>
            <a class="adm-btn {{ $unread ? 'adm-btn-outline' : 'adm-btn-primary' }}" href="{{ route('admin.system-feedback.inquiries') }}" @unless($unread) aria-current="page" @endunless>Semua pesan</a>
            <a class="adm-btn {{ $unread ? 'adm-btn-primary' : 'adm-btn-outline' }}" href="{{ route('admin.system-feedback.inquiries', ['unread' => 1]) }}" @if($unread) aria-current="page" @endif>Belum dibaca</a>
        </nav>
        <p>{{ $inquiries->total() }} pesan</p>
        @forelse($inquiries as $inquiry)
            <article class="sf-entry">
                <h3 class="sf-audit-title">{{ $inquiry->name }}</h3>
                <p class="sf-entry-meta">{{ $inquiry->email }} · {{ $inquiry->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d/m/Y H:i') }} WITA</p>
                @if($inquiry->phone)<p>Telepon {{ $inquiry->phone }}</p>@endif
                @if($inquiry->subject)<p>{{ __('app.contact_subject_'.$inquiry->subject) }}</p>@endif
                @if($inquiry->booking_reference)<p>Kode pemesanan {{ $inquiry->booking_reference }}</p>@endif
                <p class="sf-comment">{{ $inquiry->message }}</p>
                @if($inquiry->read_at)
                    <p class="sf-entry-meta">Sudah dibaca</p>
                @else
                    <form method="POST" action="{{ route('admin.system-feedback.inquiries.read', $inquiry) }}">
                        @csrf
                        @method('PATCH')
                        <button class="adm-btn adm-btn-outline" type="submit">Tandai sudah dibaca</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="sf-empty-state">{{ $unread ? 'Tidak ada pesan yang belum dibaca.' : 'Belum ada pesan kontak.' }}</p>
        @endforelse
        @include('admin.partials.pagination', ['paginator' => $inquiries])
    </section>
@endsection
