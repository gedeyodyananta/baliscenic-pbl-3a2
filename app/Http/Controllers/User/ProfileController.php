<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Support\AccountSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $unreadNotificationCount = $user->unreadUserNotifications()->count();

        return view('user.profile.index', compact('user', 'unreadNotificationCount'));
    }

    public function edit()
    {
        $user = auth()->user();

        return view('user.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $oldPhoto = $user->photo;
            $validated['photo'] = $request->file('photo')->store('profile-photos', 'public');
            $user->update($validated);

            if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
        } else {
            $user->update($validated);
        }

        return redirect()->route('profile.index')
            ->with('success', __('app.account_profile_updated'));
    }

    public function bookings()
    {
        $bookings = auth()->user()
            ->bookings()
            ->with([
                'destination',
                'review',
                'earnedVoucher',
                'payments',
                'paymentAttempts' => fn ($query) => $query
                    ->where('status', 'paid')
                    ->whereNotNull('transaction_id'),
            ])
            ->latest()
            ->paginate(3)
            ->withQueryString();

        return view('user.profile.bookings', compact('bookings'));
    }

    public function changePasswordForm()
    {
        return view('user.profile.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => __('app.account_current_password_incorrect')]);
        }

        $user->forceFill(['password' => Hash::make($request->password)])->save();
        AccountSession::refresh($request);

        return redirect()->route('profile.index')
            ->with('success', __('app.account_password_updated'));
    }
}
