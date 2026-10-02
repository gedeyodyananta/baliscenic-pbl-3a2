@extends('layouts.admin')
@section('title', $review->exists ? 'Edit Review' : 'Add Review')
@section('page_title', $review->exists ? 'Edit Review' : 'Add Review')
@section('content')
<form action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" method="POST">
@csrf @if($review->exists) @method('PUT') @endif
<div class="adm-card" style="padding:24px;">
<div class="adm-form-grid">
    <div class="adm-form-group"><label>Customer Name *</label><input name="customer_name" class="adm-form-control" required value="{{ old('customer_name', $review->customer_name) }}"></div>
    <div class="adm-form-group"><label>Country</label><input name="customer_country" class="adm-form-control" value="{{ old('customer_country', $review->customer_country) }}"></div>
    <div class="adm-form-group"><label>Rating *</label><select name="rating" class="adm-form-control">@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(old('rating', $review->rating ?? 5)==$i)>{{ $i }} Stars</option>@endfor</select></div>
    <div class="adm-form-group"><label>Status</label><select name="status" class="adm-form-control"><option value="pending" @selected(old('status', $review->status ?? 'pending')==='pending')>Pending</option><option value="approved" @selected(old('status', $review->status)==='approved')>Approved</option></select></div>
    <div class="adm-form-group"><label>Related Tour</label><select name="tour_id" class="adm-form-control"><option value="">— None —</option>@foreach($tours as $t)<option value="{{ $t->id }}" @selected(old('tour_id', $review->tour_id)==$t->id)>{{ $t->title }}</option>@endforeach</select></div>
    <div class="adm-form-group"><label>Related Day Tour</label><select name="day_tour_id" class="adm-form-control"><option value="">— None —</option>@foreach($dayTours as $dt)<option value="{{ $dt->id }}" @selected(old('day_tour_id', $review->day_tour_id)==$dt->id)>{{ $dt->title }}</option>@endforeach</select></div>
    <div class="adm-form-group full"><label>Review Text *</label><textarea name="content" class="adm-form-control" rows="4" required>{{ old('content', $review->content) }}</textarea></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary">Save</button><a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></form>
@endsection
