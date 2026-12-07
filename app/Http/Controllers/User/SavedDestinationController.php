<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\SavedDestination;
use Illuminate\Http\Request;

class SavedDestinationController extends Controller
{
    public function index(Request $request)
    {
        $destinations = $request->user()->savedDestinations()
            ->active()
            ->with('photos')
            ->withRatingSummary()
            ->orderByDesc('saved_destinations.created_at')
            ->paginate(12);

        return view('user.saved-destinations.index', compact('destinations'));
    }

    public function store(Request $request, Destination $destination)
    {
        abort_unless($destination->is_active, 404);

        SavedDestination::firstOrCreate([
            'user_id' => $request->user()->id,
            'destination_id' => $destination->id,
        ]);

        return $this->response($request, true, __('app.saved_destination_added'));
    }

    public function destroy(Request $request, Destination $destination)
    {
        SavedDestination::where('user_id', $request->user()->id)
            ->where('destination_id', $destination->id)
            ->delete();

        return $this->response($request, false, __('app.saved_destination_removed'));
    }

    private function response(Request $request, bool $saved, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(compact('saved', 'message'));
        }

        return back()->with('success', $message);
    }
}
