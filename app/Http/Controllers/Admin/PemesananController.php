<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PemesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pemesanan::with(['user', 'destinasi'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('kode_booking', 'like', "%$q%")
                   ->orWhere('nama_pemesan', 'like', "%$q%")
                   ->orWhere('email', 'like', "%$q%")
                   ->orWhere('no_telepon', 'like', "%$q%");
            });
        }

        $pemesanan = $query->paginate(20)->withQueryString();
        $statuses  = Pemesanan::allStatuses();

        return view('admin.pemesanan.index', compact('pemesanan', 'statuses'));
    }

    public function show(Pemesanan $pemesanan)
    {
        $pemesanan->load(['user', 'destinasi', 'pembayaran.rekening', 'ulasan.destinasi']);

        return view('admin.pemesanan.show', compact('pemesanan'));
    }

    // ── Update status pemesanan ───────────────────────────────────────────────
    public function updateStatus(Request $request, Pemesanan $pemesanan)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', Pemesanan::allStatuses()),
            'alasan' => 'nullable|string|max:1000',
        ]);

        $statusBaru = $request->status;
        $pemesanan->status = $statusBaru;

        if ($request->filled('alasan')) {
            $pemesanan->alasan = $request->alasan;
        }

        // Tandai dana dikembalikan jika admin set dibatalkan dan centang refund
        if ($statusBaru === Pemesanan::STATUS_DIBATALKAN && $request->boolean('dana_dikembalikan')) {
            $pemesanan->dana_dikembalikan    = true;
            $pemesanan->tgl_dana_dikembalikan = now();
        }

        $pemesanan->save();

        // Notifikasi ke customer
        $pesanMap = [
            Pemesanan::STATUS_DIBAYAR    => "Pembayaran #{$pemesanan->kode_booking} telah diverifikasi. Sampai jumpa di lokasi!",
            Pemesanan::STATUS_SELESAI    => "Pemesanan #{$pemesanan->kode_booking} telah selesai. Terima kasih telah berkunjung!",
            Pemesanan::STATUS_DIBATALKAN => "Pemesanan #{$pemesanan->kode_booking} dibatalkan. " . ($pemesanan->alasan ?? ''),
            Pemesanan::STATUS_KEDALUWARSA => "Pemesanan #{$pemesanan->kode_booking} kedaluwarsa.",
        ];

        if (isset($pesanMap[$statusBaru])) {
            Notifikasi::kirim(
                $pemesanan->id_user,
                'Update Pemesanan #' . $pemesanan->kode_booking,
                $pesanMap[$statusBaru],
                $pemesanan->id_pemesanan
            );
        }

        return back()->with('success', 'Status pemesanan diperbarui.');
    }

    // ── Verifikasi bukti pembayaran ───────────────────────────────────────────
    public function verifikasiBayar(Request $request, Pembayaran $pembayaran)
    {
        $request->validate([
            'aksi'               => 'required|in:valid,tidak_valid',
            'alasan_tidak_valid' => 'nullable|string|max:500',
        ]);

        $pemesanan = $pembayaran->pemesanan;

        if ($request->aksi === 'valid') {
            $pembayaran->update([
                'status_verifikasi'  => Pembayaran::STATUS_VALID,
                'tanggal_verifikasi' => now(),
                'alasan_tidak_valid' => null,
            ]);
            $pemesanan->update(['status' => Pemesanan::STATUS_DIBAYAR]);

            Notifikasi::kirim(
                $pemesanan->id_user,
                'Pembayaran Terverifikasi',
                "Pembayaran #{$pemesanan->kode_booking} telah diverifikasi. Tunjukkan kode booking saat tiba di lokasi.",
                $pemesanan->id_pemesanan
            );
        } else {
            $pembayaran->update([
                'status_verifikasi'  => Pembayaran::STATUS_TIDAK_VALID,
                'tanggal_verifikasi' => now(),
                'alasan_tidak_valid' => $request->alasan_tidak_valid,
            ]);
            $pemesanan->update(['status' => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN]);

            Notifikasi::kirim(
                $pemesanan->id_user,
                'Bukti Pembayaran Tidak Valid',
                "Bukti pembayaran #{$pemesanan->kode_booking} tidak valid. " .
                ($request->alasan_tidak_valid ?? '') . ' Silakan upload ulang sebelum batas waktu.',
                $pemesanan->id_pemesanan
            );
        }

        return back()->with('success', 'Verifikasi pembayaran disimpan.');
    }

    // ── Ekspor CSV ────────────────────────────────────────────────────────────
    public function export()
    {
        $filename = 'pemesanan-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
            fputcsv($handle, ['Kode', 'Nama', 'Email', 'Telepon', 'Destinasi', 'Tgl Kunjungan', 'Tiket', 'Total', 'Status', 'Dibuat']);

            Pemesanan::with('destinasi')->orderBy('id_pemesanan')->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $p) {
                    fputcsv($handle, [
                        $p->kode_booking,
                        $p->nama_pemesan,
                        $p->email,
                        $p->no_telepon,
                        $p->destinasi?->nama_destinasi ?? '-',
                        $p->tanggal_kunjungan->format('d/m/Y'),
                        $p->jumlah_tiket,
                        number_format($p->total_pembayaran, 0, ',', '.'),
                        Pemesanan::statusLabel($p->status),
                        $p->created_at->format('d/m/Y H:i'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
