<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function newsletterSubscribe(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        NewsletterSubscriber::query()->firstOrCreate(['email' => $validated['email']]);

        return redirect()->back()->with('success', 'Thank you for subscribing! We have added ' . $validated['email'] . ' to our newsletter list.');
    }
}
