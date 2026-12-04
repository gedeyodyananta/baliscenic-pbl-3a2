<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $notifications = $user->userNotifications()->visible()
            ->with(['booking' => fn ($query) => $query->where('user_id', $user->getKey())])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        $visibleIds = $notifications->getCollection()->modelKeys();
        if ($visibleIds !== []) {
            $user->unreadUserNotifications()
                ->whereKey($visibleIds)
                ->update(['is_read' => true]);

            $notifications->getCollection()->each(function ($notification): void {
                $notification->is_read = true;
            });
        }

        return view('user.notifications.index', compact('notifications'));
    }

    public function unreadCount()
    {
        $count = auth()->user()->unreadUserNotifications()->count();

        return response()->json(['count' => $count]);
    }
}
