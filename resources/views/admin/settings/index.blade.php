@extends('layouts.admin')
@section('title', 'Settings')
@section('page_title', 'Site Settings')
@section('content')
@php
    $s = fn($key, $default = '') => \App\Models\SiteSetting::get($key, $default);
@endphp
<form action="{{ route('admin.settings.update') }}" method="POST">
@csrf
<div class="adm-card" style="padding:24px;">
    <h3 style="margin-top:0;font-family:'Playfair Display',serif;color:var(--adm-primary);">Company Details</h3>
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Company Name</label><input name="company_name" class="adm-form-control" value="{{ old('company_name', $s('company_name')) }}"></div>
        <div class="adm-form-group"><label>Tagline</label><input name="company_tagline" class="adm-form-control" value="{{ old('company_tagline', $s('company_tagline')) }}"></div>
        <div class="adm-form-group"><label>Contact Email</label><input name="contact_email" class="adm-form-control" value="{{ old('contact_email', $s('contact_email')) }}"></div>
        <div class="adm-form-group"><label>Phone</label><input name="contact_phone" class="adm-form-control" value="{{ old('contact_phone', $s('contact_phone')) }}"></div>
        <div class="adm-form-group"><label>WhatsApp Number</label><input name="contact_whatsapp" class="adm-form-control" value="{{ old('contact_whatsapp', $s('contact_whatsapp')) }}"></div>
        <div class="adm-form-group full"><label>Address</label><input name="contact_address" class="adm-form-control" value="{{ old('contact_address', $s('contact_address')) }}"></div>
    </div>

    <h3 style="font-family:'Playfair Display',serif;color:var(--adm-primary);">Social Media</h3>
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Facebook URL</label><input name="social_facebook" class="adm-form-control" value="{{ old('social_facebook', $s('social_facebook')) }}"></div>
        <div class="adm-form-group"><label>Instagram URL</label><input name="social_instagram" class="adm-form-control" value="{{ old('social_instagram', $s('social_instagram')) }}"></div>
        <div class="adm-form-group"><label>YouTube URL</label><input name="social_youtube" class="adm-form-control" value="{{ old('social_youtube', $s('social_youtube')) }}"></div>
        <div class="adm-form-group"><label>TripAdvisor URL</label><input name="social_tripadvisor" class="adm-form-control" value="{{ old('social_tripadvisor', $s('social_tripadvisor')) }}"></div>
        <div class="adm-form-group"><label>Website URL</label><input name="website_url" class="adm-form-control" value="{{ old('website_url', $s('website_url')) }}"></div>
    </div>

    <h3 style="font-family:'Playfair Display',serif;color:var(--adm-primary);">Regional & SEO</h3>
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Currency</label><input name="currency" class="adm-form-control" value="{{ old('currency', $s('currency', 'USD')) }}"></div>
        <div class="adm-form-group"><label>Languages</label><input name="languages" class="adm-form-control" value="{{ old('languages', $s('languages', 'English')) }}"></div>
        <div class="adm-form-group full"><label>SEO Title</label><input name="seo_title" class="adm-form-control" value="{{ old('seo_title', $s('seo_title')) }}"></div>
        <div class="adm-form-group full"><label>SEO Description</label><textarea name="seo_description" class="adm-form-control" rows="3">{{ old('seo_description', $s('seo_description')) }}</textarea></div>
    </div>

    <button type="submit" class="adm-btn adm-btn-primary" style="margin-top:16px;"><i class="fa-solid fa-save"></i> Save Settings</button>
</div>
</form>
@endsection
