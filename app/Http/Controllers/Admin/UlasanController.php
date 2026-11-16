<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function index(Request $request)
    {
        $query = Ulasan::with(['pemesanan.user', 'destinasi'])->latest();

        if ($request->filled('status')) {
            $query->where('status_moderasi', $request->status);
        }
        if ($request->filled('destinasi')) {
            $query->where('id_destinasi', $request->destinasi);
        }

        $ulasan = $query->paginate(20)->withQueryString();

        return view('admin.ulasan.index', compact('ulasan'));
    }

    public function approve(Ulasan $ulasan)
    {
        $ulasan->update(['status_moderasi' => Ulasan::STATUS_DISETUJUI]);

        return back()->with('success', 'Ulasan disetujui.');
    }

    public function reject(Ulasan $ulasan)
    {
        $ulasan->update(['status_moderasi' => Ulasan::STATUS_MENUNGGU]);

        return back()->with('success', 'Ulasan dikembalikan ke menunggu.');
    }

    public function destroy(Ulasan $ulasan)
    {
        $ulasan->delete();

        return back()->with('success', 'Ulasan dihapus.');
    }
}
