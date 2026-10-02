@extends('layouts.admin')
@section('title', 'Page Content')
@section('page_title', 'Page Content')

@section('content')
<div class="adm-page-cards">
    @foreach($pages as $slug => $label)
        <div class="adm-page-card">
            <div class="adm-page-card-icon"><i class="fa-solid fa-file-lines"></i></div>
            <div class="adm-page-card-body">
                <h3>{{ $label }}</h3>
                <p>{{ $descriptions[$slug] ?? 'Edit page copy and images' }}</p>
                <div class="adm-page-card-actions">
                    <a href="{{ route('admin.pages.edit', $slug) }}" class="adm-btn adm-btn-primary adm-btn-sm">
                        <i class="fa-solid fa-pen"></i> Edit Content
                    </a>
                    <a href="{{ url('/' . ($slug === 'home' ? '' : $slug)) }}" class="adm-btn adm-btn-outline adm-btn-sm" target="_blank">
                        <i class="fa-solid fa-eye"></i> View
                    </a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="adm-note" style="margin-top:24px;">
    <i class="fa-solid fa-circle-info"></i>
    <span>Tours, day tours, destinations, blog posts, and global contact details are managed in their own admin sections. Use <a href="{{ route('admin.settings.index') }}">Settings</a> for phone, email & WhatsApp.</span>
</div>
@endsection
