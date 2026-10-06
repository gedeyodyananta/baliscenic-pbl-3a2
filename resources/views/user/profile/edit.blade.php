@extends('layouts.app')
@section('title', 'Edit Profile | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'profile'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>Edit Profile</h2>
                    <a href="{{ route('profile.index') }}" class="usr-back-link">
                        <i class="fa-solid fa-arrow-left"></i> Back
                    </a>
                </div>

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="usr-form">
                    @csrf

                    {{-- Photo --}}
                    <div class="usr-form-group">
                        <label>Profile Photo</label>
                        <div class="usr-photo-wrap">
                            @if($user->photo)
                                <img src="{{ asset('storage/' . $user->photo) }}" class="usr-photo-preview" id="photoPreview" alt="Photo">
                            @else
                                <div class="usr-avatar-placeholder large" id="photoPreview">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                            <label class="usr-photo-btn">
                                <i class="fa-solid fa-camera"></i> Change Photo
                                <input type="file" name="photo" accept="image/*" class="sr-only" id="photoInput">
                            </label>
                        </div>
                        @error('photo')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                            placeholder="+1 234 567 8900">
                        @error('phone')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">Save Changes</button>
                        <a href="{{ route('profile.index') }}" class="btn btn-outline">Cancel</a>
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
