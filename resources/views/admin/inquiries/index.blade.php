@extends('layouts.admin')
@section('title', 'Inquiries')
@section('page_title', 'Contact Inquiries')
@section('content')
<form class="adm-filters" method="GET">
    <select name="inquiry_status" class="adm-form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">All</option>
        @foreach(['new','replied','closed'] as $s)
            <option value="{{ $s }}" @selected(request('inquiry_status')===$s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
</form>
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Client</th><th>Country</th><th>Message</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
<tbody>
@forelse($inquiries as $inq)
<tr>
    <td><strong>{{ $inq->customer_name }}</strong></td>
    <td>{{ $inq->country ?? '—' }}</td>
    <td style="max-width:280px;">{{ Str::limit($inq->special_requirements, 80) }}</td>
    <td><span class="adm-badge adm-badge-{{ $inq->inquiry_status ?? 'new' }}">{{ ucfirst($inq->inquiry_status ?? 'new') }}</span></td>
    <td>{{ $inq->created_at->format('d M Y') }}</td>
    <td><a href="{{ route('admin.inquiries.show', $inq) }}" class="adm-btn adm-btn-outline adm-btn-sm">Reply</a></td>
</tr>
@empty
<tr><td colspan="6" class="adm-empty">No inquiries yet.</td></tr>
@endforelse
</tbody></table>
<div class="adm-pagination">{{ $inquiries->links() }}</div>
</div></div>
@endsection
