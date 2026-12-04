<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReviewAuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['review_id' => 'nullable|integer|min:1', 'booking_id' => 'nullable|integer|min:1']);
        $events = DB::table('review_moderation_events')->latest('id');
        foreach (array_filter($filters) as $field => $value) {
            $events->where($field, $value);
        }
        $events = $events->paginate(30)->withQueryString();

        return view('admin.reviews.audit', compact('events', 'filters'));
    }
}
