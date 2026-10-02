@extends('layouts.admin')
@section('title', 'Inquiry #' . $inquiry->id)
@section('page_title', 'Inquiry Details')
@section('content')
<div class="adm-grid-2">
    <div class="adm-card" style="padding:24px;">
        <h3 style="margin-top:0;font-family:'Playfair Display',serif;color:var(--adm-primary);">{{ $inquiry->customer_name }}</h3>
        <p>{{ $inquiry->customer_email }} · {{ $inquiry->customer_phone }}</p>
        @if($inquiry->country)<p><strong>Country:</strong> {{ $inquiry->country }}</p>@endif
        <p><strong>Submitted:</strong> {{ $inquiry->created_at->format('d M Y H:i') }}</p>
        <hr>
        <p>{!! nl2br(e($inquiry->special_requirements ?? 'No message')) !!}</p>
    </div>
    <div class="adm-card" style="padding:24px;">
        <form action="{{ route('admin.inquiries.update', $inquiry) }}" method="POST">
            @csrf
            <div class="adm-form-group">
                <label>Inquiry Status</label>
                <select name="inquiry_status" class="adm-form-control">
                    @foreach(['new','replied','closed'] as $s)
                        <option value="{{ $s }}" @selected(($inquiry->inquiry_status ?? 'new')===$s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-form-group">
                <label>Admin Notes</label>
                <textarea name="admin_notes" class="adm-form-control" rows="5">{{ old('admin_notes', $inquiry->admin_notes) }}</textarea>
            </div>
            <button type="submit" class="adm-btn adm-btn-primary">Save</button>
            <a href="mailto:{{ $inquiry->customer_email }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-reply"></i> Reply via Email</a>
        </form>
    </div>
</div>
@endsection
