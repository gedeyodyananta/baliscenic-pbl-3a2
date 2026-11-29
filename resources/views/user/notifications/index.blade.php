@extends('layouts.app')
@section('title', 'Notifikasi')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'user_notifications'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>Notifikasi</h2>
                </div>

                @if($notifications->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-bell-slash"></i>
                        <h3>Belum ada notifikasi</h3>
                        <p>Update pemesanan kamu akan muncul di sini.</p>
                    </div>
                @else
                    <div style="display:flex;flex-direction:column;gap:1px;">
                        @foreach($notifications as $notif)
                        <div style="padding:16px;border-bottom:1px solid var(--border-color);background:{{ $notif->is_read ? 'transparent' : 'rgba(197,168,90,0.05)' }};">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                                <div style="flex:1;">
                                    <p style="margin:0 0 4px;font-weight:{{ $notif->is_read ? '400' : '700' }};font-size:14px;">
                                        @if(!$notif->is_read)<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--accent);margin-right:6px;vertical-align:middle;"></span>@endif
                                        {{ $notif->title }}
                                    </p>
                                    <p style="margin:0;font-size:13px;color:var(--gray-dark);line-height:1.5;">{{ $notif->message }}</p>
                                    @if($notif->booking)
                                        <a href="{{ route('bookings.show', $notif->booking->booking_code) }}" style="font-size:12px;color:var(--accent);margin-top:4px;display:inline-block;">
                                            Lihat Pemesanan #{{ $notif->booking->booking_code }} →
                                        </a>
                                    @endif
                                </div>
                                <small style="color:var(--gray-dark);font-size:11px;white-space:nowrap;">{{ $notif->created_at->diffForHumans() }}</small>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div style="padding:16px;">{{ $notifications->links() }}</div>
                @endif
            </div>
        </main>
    </div>
</section>
@endsection
