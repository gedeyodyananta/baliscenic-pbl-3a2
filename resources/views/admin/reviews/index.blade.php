@extends('layouts.admin')
@section('title', 'Reviews')
@section('page_title', 'Reviews')
@section('top_actions')
    <a href="{{ route('admin.reviews.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add Review</a>
@endsection
@section('content')
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Customer</th><th>Rating</th><th>Review</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
@forelse($reviews as $r)
<tr>
    <td><strong>{{ $r->customer_name }}</strong><br><small>{{ $r->customer_country }}</small></td>
    <td class="adm-stars">@for($i=1;$i<=5;$i++){{ $i <= $r->rating ? '★' : '☆' }}@endfor</td>
    <td style="max-width:260px;">{{ Str::limit($r->content, 100) }}</td>
    <td><span class="adm-badge adm-badge-{{ $r->status }}">{{ ucfirst($r->status) }}</span></td>
    <td><div class="adm-actions">
        @if($r->status !== 'approved')
            <form action="{{ route('admin.reviews.approve', $r) }}" method="POST">@csrf<button class="adm-btn adm-btn-primary adm-btn-sm">Approve</button></form>
        @endif
        <a href="{{ route('admin.reviews.edit', $r) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
        <form action="{{ route('admin.reviews.destroy', $r) }}" method="POST" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
    </div></td>
</tr>
@empty
<tr><td colspan="5" class="adm-empty">No reviews yet.</td></tr>
@endforelse
</tbody></table>
<div class="adm-pagination">{{ $reviews->links() }}</div>
</div></div>
@endsection
