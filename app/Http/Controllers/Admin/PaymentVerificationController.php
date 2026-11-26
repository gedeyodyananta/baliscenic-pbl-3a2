<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentVerificationController extends Controller
{
    /**
     * List all bookings awaiting payment verification,
     * with an optional selected booking for the detail panel.
     */
    public function index(Request $request)
    {
        // All bookings in verifying state, oldest first (most urgent first)
        $queue = Booking::with(['tour', 'dayTour'])
            ->where('payment_status', 'verifying')
            ->orderBy('updated_at')
            ->get();

        $totalPending = $queue->count();

        // Selected booking for detail panel
        $selected = null;
        $selectedId = $request->input('booking', $queue->first()?->id);
        if ($selectedId) {
            $selected = $queue->firstWhere('id', $selectedId)
                       ?? Booking::with(['tour', 'dayTour'])->find($selectedId);
        }

        return view('admin.payment-verification.index', compact(
            'queue', 'totalPending', 'selected'
        ));
    }

    /**
     * Approve — mark payment as paid, booking as confirmed.
     */
    public function approve(Request $request, Booking $booking)
    {
        $booking->payment_status = 'paid';
        $booking->status         = 'confirmed';
        if ($request->filled('admin_notes')) {
            $booking->admin_notes = $request->admin_notes;
        }
        $booking->save();

        return redirect()
            ->route('admin.payment-verification.index')
            ->with('success', "Payment for #{$this->code($booking)} approved. E-ticket issued.");
    }

    /**
     * Decline — mark payment as pending again, booking stays pending.
     */
    public function decline(Request $request, Booking $booking)
    {
        $booking->payment_status = 'pending';
        $booking->status         = 'declined';
        if ($request->filled('admin_notes')) {
            $booking->admin_notes = $request->admin_notes;
        }
        $booking->save();

        return redirect()
            ->route('admin.payment-verification.index')
            ->with('error', "Booking #{$this->code($booking)} declined.");
    }

    private function code(Booking $booking): string
    {
        return 'BS-' . $booking->created_at->format('Y') . '-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT);
    }
}
