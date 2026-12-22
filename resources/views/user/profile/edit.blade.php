@extends('layouts.app')
@section('title', __('app.edit') . ' ' . __('app.nav_profile') . ' | Bali Scenic')

@section('content')
<x-account-shell active="profile" class="usr-profile-edit-page">
            @include('user.profile._page-heading', [
                'title' => __('app.account_update_profile'),
                'description' => __('app.account_update_profile_description'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
            ])

            <x-card aria-labelledby="usr-account-page-title">

                @if($errors->any())
                    <x-alert variant="error" role="alert">
                        <ul>
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </x-alert>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-[18px]" data-confirm-unsaved @if($errors->any()) data-restored-draft @endif>
                    @csrf

                    <x-form.field variant="account" :hint="__('app.account_photo_requirements')" :error="$errors->first('photo')" error-id="photo-error">
                        <span class="font-sans text-[12px] font-bold text-[#303030]">{{ __('app.account_profile_photo') }}</span>
                        <div class="flex items-center gap-5">
                            @if($user->photo)
                                <img src="{{ asset('storage/' . $user->photo) }}"
                                     class="w-[72px] h-[72px] rounded-full object-cover border-2 border-[var(--bs-outline)]" id="photoPreview" alt="{{ $user->name }}">
                            @else
                                <div class="w-[72px] h-[72px] rounded-full bg-primary text-white font-serif text-[28px] font-bold flex items-center justify-center shrink-0" id="photoPreview">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                            <label for="photoInput" class="inline-flex items-center gap-2 py-2 px-4 max-[560px]:min-h-[44px] max-[560px]:px-3 border-[1.5px] border-[var(--bs-outline)] rounded-[8px] font-sans text-[12px] font-semibold text-primary cursor-pointer transition-[border-color,background-color] duration-200 hover:border-primary hover:bg-[rgba(23,69,47,0.06)] focus-within:outline-3 focus-within:outline-primary focus-within:outline-offset-3">
                                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                {{ __('app.account_change_photo') }}
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                                       class="sr-only" id="photoInput"
                                       aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                                       @if($errors->has('photo')) aria-describedby="photo-error" @endif>
                            </label>
                        </div>
                    </x-form.field>

                    <x-form.field variant="account" for="name" :label="__('app.register_name')"
                                  :error="$errors->first('name')" error-id="name-error">
                        <x-form.input variant="account" type="text" id="name" name="name"
                                      :value="old('name', $user->name)" required
                                      aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('name') ? 'name-error' : null" />
                    </x-form.field>

                    <x-form.field variant="account" for="email" :label="__('app.login_email')"
                                  :hint="__('app.account_email_readonly')" hint-id="email-help">
                        <x-form.input variant="account" type="email" id="email" :value="$user->email" readonly
                                      aria-describedby="email-help" />
                    </x-form.field>

                    <div class="flex gap-3 pt-2 max-[760px]:flex-col max-[760px]:[&>*]:w-full">
                        <x-button type="submit" variant="primary">{{ __('app.save') }}</x-button>
                        <x-button :href="route('profile.index')" variant="outline">{{ __('app.cancel') }}</x-button>
                    </div>
                </form>
            </x-card>
</x-account-shell>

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
            img.className = 'w-[72px] h-[72px] rounded-full object-cover border-2 border-[var(--bs-outline)]';
            img.id = 'photoPreview';
            preview.replaceWith(img);
        }
    };
    reader.readAsDataURL(file);
});
</script>
@endsection
@endsection
