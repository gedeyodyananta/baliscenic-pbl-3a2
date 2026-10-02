<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['tour', 'dayTour'])
            ->where('booking_type', 'enquiry')
            ->latest();

        if ($request->filled('inquiry_status')) {
            $query->where('inquiry_status', $request->inquiry_status);
        }

        $inquiries = $query->paginate(20)->withQueryString();

        return view('admin.inquiries.index', compact('inquiries'));
    }

    public function show(Booking $inquiry)
    {
        abort_unless($inquiry->booking_type === 'enquiry', 404);
        $inquiry->load(['tour', 'dayTour']);

        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function update(Request $request, Booking $inquiry)
    {
        abort_unless($inquiry->booking_type === 'enquiry', 404);

        $request->validate([
            'inquiry_status' => 'required|in:new,replied,closed',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $inquiry->inquiry_status = $request->inquiry_status;
        $inquiry->admin_notes = $request->admin_notes;
        if ($request->inquiry_status === 'replied') {
            $inquiry->replied_at = now();
        }
        $inquiry->save();

        return back()->with('success', 'Inquiry updated successfully.');
    }
}
