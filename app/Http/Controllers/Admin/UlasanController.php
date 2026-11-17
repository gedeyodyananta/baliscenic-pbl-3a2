<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destinasi;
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
            $query->where('destinasi_id', $request->destinasi);
        }

        $ulasan    = $query->paginate(20)->withQueryString();
        $destinasi = Destinasi::orderBy('nama_destinasi')->get(['id', 'nama_destinasi']);

        return view('admin.ulasan.index', compact('ulasan', 'destinasi'));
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
