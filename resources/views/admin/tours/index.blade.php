@extends('layouts.admin')
@section('title', 'Tours')
@section('page_title', 'Multi-Day Tours')

@section('top_actions')
    <a href="{{ route('admin.tours.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add Tour</a>
@endsection

@section('content')
<div class="adm-card">
    <div class="adm-card-body">
        @if($tours->isEmpty())
            <div class="adm-empty">No tours yet. <a href="{{ route('admin.tours.create') }}">Add your first tour</a>.</div>
        @else
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Tour</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tours as $tour)
                        <tr>
                            <td>
                                <strong>{{ $tour->title }}</strong><br>
                                <small style="color:var(--adm-muted);">{{ $tour->slug }}</small>
                            </td>
                            <td>{{ $tour->duration_days }}D / {{ $tour->duration_nights }}N</td>
                            <td>${{ number_format($tour->price) }}</td>
                            <td>{{ $tour->category }}</td>
                            <td>{{ $tour->days_count }}</td>
                            <td><span class="adm-badge adm-badge-{{ $tour->status ?? 'published' }}">{{ ucfirst($tour->status ?? 'published') }}</span></td>
                            <td>
                                <div class="adm-actions">
                                    <a href="{{ route('admin.tours.edit', $tour) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
                                    <form action="{{ route('admin.tours.toggle-status', $tour) }}" method="POST">@csrf
                                        <button class="adm-btn adm-btn-primary adm-btn-sm">{{ ($tour->status ?? 'published') === 'published' ? 'Unpublish' : 'Publish' }}</button>
                                    </form>
                                    <form action="{{ route('admin.tours.destroy', $tour) }}" method="POST" onsubmit="admConfirmSubmit(event, 'Hapus paket perjalanan ini? Data yang dihapus tidak dapat dikembalikan.', 'Hapus Paket')">@csrf @method('DELETE')
                                        <button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
