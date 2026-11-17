<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;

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

    public function unreadCount()
    {
        $count = auth()->user()->notifikasiBelumDibaca()->count();

        return response()->json(['count' => $count]);
    }
}
