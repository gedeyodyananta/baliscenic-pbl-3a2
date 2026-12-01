@extends('layouts.app')
@section('title', __('app.edit') . ' ' . __('app.nav_profile') . ' | Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-account-page usr-profile-edit-page">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'profile'])

        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.account_update_profile'),
                'description' => __('app.account_update_profile_description'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
            ])

            <div class="usr-card" aria-labelledby="usr-account-page-title">

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="usr-alert usr-alert-error" role="alert">
                        <ul style="margin:0;padding-left:16px;">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="usr-form">
                    @csrf

                    <div class="usr-form-group">
                        <span class="usr-form-label">{{ __('app.account_profile_photo') }}</span>
                        <div class="usr-photo-wrap">
                            @if($user->photo)
                                <img src="{{ asset('storage/' . $user->photo) }}"
                                     class="usr-photo-preview" id="photoPreview" alt="{{ $user->name }}">
                            @else
                                <div class="usr-avatar-placeholder large" id="photoPreview">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                            <label for="photoInput" class="usr-photo-btn">
                                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                {{ __('app.account_change_photo') }}
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                                       class="sr-only" id="photoInput"
                                       aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                                       @if($errors->has('photo')) aria-describedby="photo-error" @endif>
                            </label>
                        </div>
                        <span class="usr-form-hint">{{ __('app.account_photo_requirements') }}</span>
                        @error('photo')<span class="usr-error" id="photo-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="name">{{ __('app.register_name') }}</label>
                        <input type="text" id="name" name="name"
                               value="{{ old('name', $user->name) }}" required
                               aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                               @if($errors->has('name')) aria-describedby="name-error" @endif>
                        @error('name')<span class="usr-error" id="name-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="email">{{ __('app.login_email') }}</label>
                        <input type="email" id="email" value="{{ $user->email }}" readonly
                               aria-describedby="email-help">
                        <span class="usr-form-hint" id="email-help">{{ __('app.account_email_readonly') }}</span>
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">{{ __('app.save') }}</button>
                        <a href="{{ route('profile.index') }}" class="btn btn-outline">{{ __('app.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@section('scripts')
<script>
const photoInput = document.getElementById('photoInput');
photoInput?.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(event) {
        const preview = document.getElementById('photoPreview');
        if (!preview || typeof event.target.result !== 'string') return;
        if (preview.tagName === 'IMG') {
            preview.src = event.target.result;
        } else {
            const img = document.createElement('img');
            img.src = event.target.result;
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
