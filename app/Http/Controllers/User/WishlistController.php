<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $items = auth()->user()
            ->wishlists()
            ->with(['tour', 'dayTour'])
            ->latest()
            ->get();

        return view('user.wishlist.index', compact('items'));
    }

    public function toggle(Request $request)
    {
        $validated = $request->validate([
            'tour_id'     => 'nullable|integer|exists:tours,id',
            'day_tour_id' => 'nullable|integer|exists:day_tours,id',
        ]);

        if (empty($validated['tour_id']) && empty($validated['day_tour_id'])) {
            return response()->json(['error' => 'No tour specified.'], 422);
        }

        $user = auth()->user();
        $query = $user->wishlists();

        if (! empty($validated['tour_id'])) {
            $existing = $query->where('tour_id', $validated['tour_id'])->first();
        } else {
            $existing = $query->where('day_tour_id', $validated['day_tour_id'])->first();
        }

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Wishlist::create([
                'user_id'     => $user->id,
                'tour_id'     => $validated['tour_id'] ?? null,
                'day_tour_id' => $validated['day_tour_id'] ?? null,
            ]);
            $saved = true;
        }

        if ($request->wantsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back()->with('success', $saved ? 'Added to wishlist.' : 'Removed from wishlist.');
    }

    public function remove(Request $request)
    {
        $validated = $request->validate([
            'tour_id'     => 'nullable|integer|exists:tours,id',
            'day_tour_id' => 'nullable|integer|exists:day_tours,id',
        ]);

        auth()->user()
            ->wishlists()
            ->when(! empty($validated['tour_id']), fn ($q) => $q->where('tour_id', $validated['tour_id']))
            ->when(! empty($validated['day_tour_id']), fn ($q) => $q->where('day_tour_id', $validated['day_tour_id']))
            ->delete();

        return back()->with('success', 'Removed from wishlist.');
    }
}
