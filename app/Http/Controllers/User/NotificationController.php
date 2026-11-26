<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $notifications = $user->userNotifications()
            ->with('booking')
            ->latest()
            ->paginate(20);

        $user->unreadUserNotifications()->update(['is_read' => true]);

        return view('user.notifications.index', compact('notifications'));
    }

    public function unreadCount()
    {
        $count = auth()->user()->unreadUserNotifications()->count();

        return response()->json(['count' => $count]);
    }
}
