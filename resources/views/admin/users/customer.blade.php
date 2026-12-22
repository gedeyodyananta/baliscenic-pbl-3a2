@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('customer_management.details'))
@section('page_title', __('customer_management.details'))
@section('top_actions')
    <x-back-link :href="route('admin.users.index')" class="adm-btn adm-btn-outline">{{ __('customer_management.back') }}</x-back-link>
@endsection

@section('content')
    @php($action = $user->is_active ? 'suspend' : 'reactivate')
    <section class="rv-panel sf-panel">
        <h2>{{ $user->name }}</h2>
        <dl class="adm-form-grid customer-details">
            <div><dt>{{ __('customer_management.email') }}</dt><dd>{{ $user->email ?? '—' }}</dd></div>
            <div><dt>{{ __('customer_management.username') }}</dt><dd>{{ $user->username ?? '—' }}</dd></div>
            <div><dt>{{ __('customer_management.status') }}</dt><dd>{{ __('customer_management.'.($user->is_active ? 'active' : 'inactive')) }}</dd></div>
            <div><dt>{{ __('customer_management.bookings') }}</dt><dd>{{ $bookingCount }}</dd></div>
        </dl>
    </section>

    <form class="rv-panel sf-panel" method="POST" action="{{ route('admin.users.access', $user) }}" data-explicit-submit data-confirm-unsaved @if(old('reason')) data-restored-draft @endif>
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="{{ $action }}">
        <h2>{{ __('customer_management.access') }}</h2>
        <div class="adm-form-group">
            <label for="access-reason">{{ __('customer_management.reason') }}</label>
            <textarea id="access-reason" name="reason" class="adm-form-control" rows="3" required maxlength="1000"
                      @error('reason') aria-invalid="true" aria-describedby="access-reason-error" @enderror>{{ old('reason') }}</textarea>
            @error('reason')<p class="adm-field-error" id="access-reason-error">{{ $message }}</p>@enderror
        </div>
        <label><input type="checkbox" name="confirm" value="1" required
                      @error('confirm') aria-invalid="true" aria-describedby="access-confirm-error" @enderror> {{ __('customer_management.confirm_'.$action) }}</label>
        @error('confirm')<p class="adm-field-error" id="access-confirm-error">{{ $message }}</p>@enderror
        <div class="sf-status">
            <button type="submit" class="adm-btn {{ $user->is_active ? 'adm-btn-danger' : 'adm-btn-primary' }}">{{ __('customer_management.'.$action) }}</button>
        </div>
    </form>

    <section class="rv-panel sf-panel">
        <h2>{{ __('customer_management.history') }}</h2>
        @forelse($events as $event)
            <article class="sf-entry customer-details">
                <strong>{{ __('customer_management.'.($event->is_active ? 'reactivated' : 'suspended')) }}</strong>
                <div>{{ \Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y H:i') }} WITA · {{ __('customer_management.actor') }} {{ $event->actor_id }}</div>
                <p>{{ $event->reason }}</p>
            </article>
        @empty
            <p>{{ __('customer_management.history_empty') }}</p>
        @endforelse
        @include('admin.partials.pagination', ['paginator' => $events])
    </section>
@endsection
