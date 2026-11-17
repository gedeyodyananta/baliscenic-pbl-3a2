<?php

namespace App\Http\Controllers;

use App\Models\Destinasi;
use App\Models\Ulasan;

class HomeController extends Controller
{
    public function index()
    {
        $destinasi = Destinasi::aktif()
            ->withCount(['ulasanDisetujui'])
            ->orderBy('urutan')
            ->limit(6)
            ->get();

        $ulasanTerbaru = Ulasan::disetujui()
            ->with(['pemesanan.user', 'destinasi'])
            ->latest()
            ->limit(6)
            ->get();

        return view('home', compact('destinasi', 'ulasanTerbaru'));
    }
}
