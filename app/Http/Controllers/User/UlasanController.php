<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function create(Request $request)
    {
        $pemesanan = null;

        if ($request->filled('kode_booking')) {
            $pemesanan = Pemesanan::where('kode_booking', $request->kode_booking)
                ->where('id_user', auth()->id())
                ->with(['destinasi'])
                ->first();

            // Validasi boleh ulasan
            if ($pemesanan && ! $pemesanan->bolehUlasan()) {
                $pemesanan = null;
            }
        }

        // Semua pemesanan yang boleh diulas oleh user ini
        $pemesananBolehUlasan = Pemesanan::where('id_user', auth()->id())
            ->whereDoesntHave('ulasan')
            ->where(function ($q) {
                $q->where('status', Pemesanan::STATUS_SELESAI)
                  ->orWhere(function ($q2) {
                      $q2->where('status', Pemesanan::STATUS_DIBAYAR)
                         ->whereDate('tanggal_kunjungan', '<=', now()->toDateString());
                  });
            })
            ->with('destinasi')
            ->latest()
            ->get();

        return view('user.ulasan.create', compact('pemesanan', 'pemesananBolehUlasan'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pemesanan' => 'required|integer',
            'rating'       => 'required|integer|min:1|max:5',
            'komentar'     => 'nullable|string|max:2000',
        ]);

        // Pastikan pemesanan milik user ini dan boleh diulas
        $pemesanan = Pemesanan::where('id_pemesanan', $validated['id_pemesanan'])
            ->where('id_user', auth()->id())
            ->firstOrFail();

        if (! $pemesanan->bolehUlasan()) {
            return back()->with('error', 'Pemesanan ini tidak dapat diberi ulasan.');
        }

        Ulasan::create([
            'id_pemesanan'    => $pemesanan->id_pemesanan,
            'id_destinasi'    => $pemesanan->id_destinasi,
            'rating'          => $validated['rating'],
            'komentar'        => $validated['komentar'] ?? null,
            'status_moderasi' => Ulasan::STATUS_MENUNGGU,
        ]);

        return redirect()->route('profile.pemesanan')
            ->with('success', 'Ulasan berhasil dikirim. Akan tampil setelah disetujui admin.');
    }
}
