<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destinasi;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use App\Models\Ulasan;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Statistik ringkasan
        $stats = [
            'total_pemesanan'       => Pemesanan::count(),
            'menunggu_verifikasi'   => Pemesanan::where('status', Pemesanan::STATUS_MENUNGGU_VERIFIKASI)->count(),
            'total_destinasi'       => Destinasi::count(),
            'ulasan_menunggu'       => Ulasan::where('status_moderasi', Ulasan::STATUS_MENUNGGU)->count(),
            'total_customer'        => User::where('role', 'customer')->count(),
            'total_pendapatan'      => Pemesanan::whereIn('status', [
                                            Pemesanan::STATUS_DIBAYAR,
                                            Pemesanan::STATUS_SELESAI,
                                        ])->sum('total_pembayaran'),
        ];

        // Pemesanan terbaru (6 terakhir)
        $pemesananTerbaru = Pemesanan::with(['user', 'destinasi'])
            ->latest()
            ->limit(6)
            ->get();

        // Pemesanan menunggu verifikasi
        $menungguVerifikasi = Pemesanan::with(['user', 'destinasi', 'pembayaran.rekening'])
            ->where('status', Pemesanan::STATUS_MENUNGGU_VERIFIKASI)
            ->latest()
            ->limit(5)
            ->get();

        // Grafik pemesanan 6 bulan terakhir
        $bulanLabels = collect();
        $bulanData   = collect();
        for ($i = 5; $i >= 0; $i--) {
            $tgl = now()->subMonths($i);
            $bulanLabels->push($tgl->translatedFormat('M Y'));
            $bulanData->push(
                Pemesanan::whereYear('created_at', $tgl->year)
                         ->whereMonth('created_at', $tgl->month)
                         ->count()
            );
        }

        // Ulasan terbaru menunggu moderasi
        $ulasanTerbaru = Ulasan::with(['pemesanan.user', 'destinasi'])
            ->where('status_moderasi', Ulasan::STATUS_MENUNGGU)
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', compact(
            'stats',
            'pemesananTerbaru',
            'menungguVerifikasi',
            'bulanLabels',
            'bulanData',
            'ulasanTerbaru'
        ));
    }
}
