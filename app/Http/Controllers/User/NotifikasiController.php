<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index()
    {
        $notifikasi = auth()->user()
            ->notifikasi()
            ->with('pemesanan')
            ->latest()
            ->paginate(20);

        // Tandai semua dibaca saat halaman dibuka
        auth()->user()->notifikasi()->where('sudah_dibaca', false)->update(['sudah_dibaca' => true]);

        return view('user.notifikasi.index', compact('notifikasi'));
    }

    public function markRead(Notifikasi $notifikasi)
    {
        abort_if($notifikasi->id_user !== auth()->id(), 403);
        $notifikasi->update(['sudah_dibaca' => true]);

        return response()->json(['ok' => true]);
    }

    public function unreadCount()
    {
        $count = auth()->user()->notifikasi()->where('sudah_dibaca', false)->count();
        return response()->json(['count' => $count]);
    }
}
