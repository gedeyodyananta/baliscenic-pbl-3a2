<?php

namespace App\Http\Controllers;

use App\Models\Destinasi;
use App\Models\Notifikasi;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use App\Models\RekeningPembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PemesananController extends Controller
{
    // ── Form buat pemesanan baru ──────────────────────────────────────────────
    public function create(Request $request)
    {
        // Bisa dipanggil dengan ?id_destinasi=X
        $destinasi = null;
        if ($request->filled('id_destinasi')) {
            $destinasi = Destinasi::aktif()->findOrFail($request->id_destinasi);
        }

        $semuaDestinasi = Destinasi::aktif()->orderBy('nama_destinasi')->get();

        return view('pemesanan.create', compact('destinasi', 'semuaDestinasi'));
    }

    // ── Simpan pemesanan ──────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_destinasi'      => 'required|integer|exists:destinasi,id_destinasi',
            'nama_pemesan'      => 'required|string|max:100',
            'alamat'            => 'nullable|string|max:255',
            'no_telepon'        => 'required|string|max:20',
            'email'             => 'required|email|max:100',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jumlah_tiket'      => 'required|integer|min:1',
        ]);

        $destinasi  = Destinasi::findOrFail($validated['id_destinasi']);
        $totalBayar = $destinasi->harga_tiket * $validated['jumlah_tiket'];

        // Batas waktu bayar = 24 jam dari sekarang
        $batasWaktu = now()->addHours(24);

        $pemesanan = Pemesanan::create([
            'kode_booking'          => Pemesanan::generateKode(),
            'id_user'               => auth()->id(),
            'id_destinasi'          => $destinasi->id_destinasi,
            'nama_pemesan'          => $validated['nama_pemesan'],
            'alamat'                => $validated['alamat'] ?? null,
            'no_telepon'            => $validated['no_telepon'],
            'email'                 => $validated['email'],
            'tanggal_kunjungan'     => $validated['tanggal_kunjungan'],
            'jumlah_tiket'          => $validated['jumlah_tiket'],
            'total_pembayaran'      => $totalBayar,
            'status'                => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran'=> $batasWaktu,
        ]);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Berhasil Dibuat',
            "Pemesanan #{$pemesanan->kode_booking} berhasil. Silakan lakukan pembayaran sebelum {$batasWaktu->format('d M Y H:i')}.",
            $pemesanan->id_pemesanan
        );

        return redirect()->route('pemesanan.show', $pemesanan->kode_booking)
            ->with('success', "Pemesanan berhasil! Kode booking: {$pemesanan->kode_booking}");
    }

    // ── Detail pemesanan ──────────────────────────────────────────────────────
    public function show(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('id_user', auth()->id())
            ->with(['destinasi.foto', 'pembayaran.rekening', 'ulasan'])
            ->firstOrFail();

        // Cek kedaluwarsa secara real-time
        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            $pemesanan->refresh();
        }

        $rekeningAktif = RekeningPembayaran::aktif()->get();

        return view('pemesanan.show', compact('pemesanan', 'rekeningAktif'));
    }

    // ── Upload bukti bayar ────────────────────────────────────────────────────
    public function uploadBukti(Request $request, string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('id_user', auth()->id())
            ->firstOrFail();

        // Cek kedaluwarsa
        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            return back()->with('error', 'Batas waktu pembayaran sudah habis. Pemesanan kedaluwarsa.');
        }

        if ($pemesanan->status !== Pemesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->with('error', 'Pemesanan tidak dalam status menunggu pembayaran.');
        }

        $validated = $request->validate([
            'id_rekening'    => 'required|exists:rekening_pembayaran,id',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        $path = $request->file('bukti_transfer')->store('bukti-transfer', 'public');

        Pembayaran::create([
            'id_pemesanan'      => $pemesanan->id_pemesanan,
            'id_rekening'       => $validated['id_rekening'],
            'bukti_transfer'    => $path,
            'tanggal_upload'    => now(),
            'status_verifikasi' => Pembayaran::STATUS_MENUNGGU,
        ]);

        $pemesanan->update(['status' => Pemesanan::STATUS_MENUNGGU_VERIFIKASI]);

        Notifikasi::kirim(
            auth()->id(),
            'Bukti Pembayaran Dikirim',
            "Bukti pembayaran #{$pemesanan->kode_booking} sedang menunggu verifikasi.",
            $pemesanan->id_pemesanan
        );

        return back()->with('success', 'Bukti pembayaran berhasil diupload. Menunggu verifikasi.');
    }

    // ── Batalkan pemesanan (Customer) ─────────────────────────────────────────
    public function batalkan(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('id_user', auth()->id())
            ->firstOrFail();

        if (! $pemesanan->bolehDibatalkanCustomer()) {
            return back()->with('error', 'Pemesanan hanya bisa dibatalkan saat status Menunggu Pembayaran.');
        }

        $pemesanan->update([
            'status' => Pemesanan::STATUS_DIBATALKAN,
            'alasan' => 'Dibatalkan oleh customer.',
        ]);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Dibatalkan',
            "Pemesanan #{$pemesanan->kode_booking} telah dibatalkan.",
            $pemesanan->id_pemesanan
        );

        return redirect()->route('profile.pemesanan')
            ->with('success', 'Pemesanan berhasil dibatalkan.');
    }
}
