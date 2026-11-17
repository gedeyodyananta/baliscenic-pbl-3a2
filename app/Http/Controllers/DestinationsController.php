<?php

namespace App\Http\Controllers;

use App\Models\Destinasi;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class DestinationsController extends Controller
{
    public function index(Request $request)
    {
        $query = Destinasi::aktif()->withCount(['ulasanDisetujui']);

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('nama_destinasi', 'like', "%$q%")
                   ->orWhere('lokasi', 'like', "%$q%")
                   ->orWhere('jenis_wisata_alam', 'like', "%$q%");
            });
        }

        if ($request->filled('jenis')) {
            $query->where('jenis_wisata_alam', $request->jenis);
        }

        $destinasi = $query->orderBy('urutan')->orderBy('id')->paginate(12)->withQueryString();

        // Ambil semua jenis wisata alam unik untuk filter
        $jenisWisata = Destinasi::aktif()
            ->whereNotNull('jenis_wisata_alam')
            ->distinct()
            ->pluck('jenis_wisata_alam')
            ->sort()
            ->values();

        return view('destinations.index', compact('destinasi', 'jenisWisata'));
    }

    public function show(string $slug)
    {
        $destinasi = Destinasi::aktif()
            ->where('slug', $slug)
            ->with(['foto'])
            ->firstOrFail();

        $ulasan = $destinasi->ulasanDisetujui()
            ->with('pemesanan.user')
            ->latest()
            ->get();

        $rataRating  = $ulasan->avg('rating') ?? 0;
        $jumlahUlasan = $ulasan->count();

        // Destinasi lain yang serupa (jenis wisata sama, beda slug)
        $destinasiTerkait = Destinasi::aktif()
            ->where('slug', '!=', $slug)
            ->when($destinasi->jenis_wisata_alam, fn ($q) =>
                $q->where('jenis_wisata_alam', $destinasi->jenis_wisata_alam)
            )
            ->limit(3)
            ->get();

        if ($destinasiTerkait->count() < 3) {
            $ids = $destinasiTerkait->pluck('id')->push($destinasi->id);
            $tambahan = Destinasi::aktif()
                ->whereNotIn('id', $ids)
                ->limit(3 - $destinasiTerkait->count())
                ->get();
            $destinasiTerkait = $destinasiTerkait->concat($tambahan);
        }

        return view('destinations.show', compact(
            'destinasi',
            'ulasan',
            'rataRating',
            'jumlahUlasan',
            'destinasiTerkait'
        ));
    }
}
