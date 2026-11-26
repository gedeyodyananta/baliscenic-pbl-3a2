@extends('layouts.app')
@section('title', __('app.edit') . ' ' . __('app.nav_profile') . ' — Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section usr-profile-edit-page">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'profile'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>{{ __('app.edit') }} {{ __('app.nav_profile') }}</h2>
                    <a href="{{ route('profile.index') }}" class="usr-back-link">
                        <i class="fa-solid fa-arrow-left"></i> {{ __('app.back') }}
                    </a>
                </div>

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="usr-alert usr-alert-error">
                        <ul style="margin:0;padding-left:16px;">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="usr-form">
                    @csrf

                    {{-- Foto profil --}}
                    <div class="usr-form-group">
                        <label>{{ app()->getLocale() === 'id' ? 'Foto Profil' : 'Profile Photo' }}</label>
                        <div class="usr-photo-wrap">
                            @if($user->foto_profil)
                                <img src="{{ asset('storage/' . $user->foto_profil) }}"
                                     class="usr-photo-preview" id="photoPreview" alt="{{ $user->nama }}">
                            @else
                                <div class="usr-avatar-placeholder large" id="photoPreview">
                                    {{ strtoupper(substr($user->nama, 0, 1)) }}
                                </div>
                            @endif
                            <label class="usr-photo-btn">
                                <i class="fa-solid fa-camera"></i>
                                {{ app()->getLocale() === 'id' ? 'Ganti Foto' : 'Change Photo' }}
                                <input type="file" name="foto_profil" accept="image/*" class="sr-only" id="photoInput">
                            </label>
                        </div>
                        @error('foto_profil')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="nama">{{ __('app.register_name') }}</label>
                        <input type="text" id="nama" name="nama"
                               value="{{ old('nama', $user->nama) }}" required>
                        @error('nama')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">{{ __('app.save') }}</button>
                        <a href="{{ route('profile.index') }}" class="btn btn-outline">{{ __('app.cancel') }}</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</section>

@section('scripts')
<script>
document.getElementById('photoInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const preview = document.getElementById('photoPreview');
        if (preview.tagName === 'IMG') {
            preview.src = ev.target.result;
        } else {
            const img = document.createElement('img');
            img.src = ev.target.result;
            img.className = 'usr-photo-preview';
            img.id = 'photoPreview';
            preview.replaceWith(img);
        }
    };
    reader.readAsDataURL(file);
});
</script>
@endsection
@endsection
