<?php

namespace App\Http\Controllers;

use App\Models\Destinasi;
use App\Models\Notifikasi;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use App\Models\RekeningPembayaran;
use Illuminate\Http\Request;

class PemesananController extends Controller
{
    public function create(Request $request)
    {
        $destinasi = $request->filled('destinasi_id')
            ? Destinasi::aktif()->findOrFail($request->destinasi_id)
            : null;

        $semuaDestinasi = Destinasi::aktif()->orderBy('nama_destinasi')->get();

        return view('pemesanan.create', compact('destinasi', 'semuaDestinasi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destinasi_id'      => 'required|integer|exists:destinasi,id',
            'nama_pemesan'      => 'required|string|max:100',
            'alamat'            => 'nullable|string|max:255',
            'no_telepon'        => 'required|string|max:20',
            'email'             => 'required|email|max:100',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jumlah_tiket'      => 'required|integer|min:1',
        ]);

        $destinasi  = Destinasi::findOrFail($validated['destinasi_id']);
        $totalBayar = $destinasi->harga_tiket * $validated['jumlah_tiket'];
        $batasWaktu = now()->addHours(24);

        $pemesanan = Pemesanan::create([
            'kode_booking'           => Pemesanan::generateKode(),
            'user_id'                => auth()->id(),
            'destinasi_id'           => $destinasi->id,
            'nama_pemesan'           => $validated['nama_pemesan'],
            'alamat'                 => $validated['alamat'] ?? null,
            'no_telepon'             => $validated['no_telepon'],
            'email'                  => $validated['email'],
            'tanggal_kunjungan'      => $validated['tanggal_kunjungan'],
            'jumlah_tiket'           => $validated['jumlah_tiket'],
            'total_pembayaran'       => $totalBayar,
            'status'                 => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran' => $batasWaktu,
        ]);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Berhasil Dibuat',
            "Pemesanan #{$pemesanan->kode_booking} berhasil. Silakan bayar sebelum {$batasWaktu->format('d M Y H:i')}.",
            $pemesanan->id
        );

        return redirect()->route('pemesanan.show', $pemesanan->kode_booking)
            ->with('success', "Pemesanan berhasil! Kode booking: {$pemesanan->kode_booking}");
    }

    public function show(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->with(['destinasi.foto', 'pembayaran.rekening', 'ulasan'])
            ->firstOrFail();

        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            $pemesanan->refresh();
        }

        $rekeningAktif = RekeningPembayaran::aktif()->get();

        return view('pemesanan.show', compact('pemesanan', 'rekeningAktif'));
    }

    public function uploadBukti(Request $request, string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            return back()->with('error', 'Batas waktu pembayaran sudah habis. Pemesanan kedaluwarsa.');
        }

        if ($pemesanan->status !== Pemesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->with('error', 'Pemesanan tidak dalam status menunggu pembayaran.');
        }

        $validated = $request->validate([
            'rekening_id'    => 'required|exists:rekening_pembayaran,id',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        $path = $request->file('bukti_transfer')->store('bukti-transfer', 'public');

        Pembayaran::create([
            'pemesanan_id'      => $pemesanan->id,
            'rekening_id'       => $validated['rekening_id'],
            'bukti_transfer'    => $path,
            'tanggal_upload'    => now(),
            'status_verifikasi' => Pembayaran::STATUS_MENUNGGU,
        ]);

        $pemesanan->update(['status' => Pemesanan::STATUS_MENUNGGU_VERIFIKASI]);

        Notifikasi::kirim(
            auth()->id(),
            'Bukti Pembayaran Dikirim',
            "Bukti pembayaran #{$pemesanan->kode_booking} sedang menunggu verifikasi.",
            $pemesanan->id
        );

        return back()->with('success', 'Bukti pembayaran berhasil diupload. Menunggu verifikasi.');
    }

    public function batalkan(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (! $pemesanan->bolehDibatalkanCustomer()) {
            return back()->with('error', 'Pemesanan hanya bisa dibatalkan saat status Menunggu Pembayaran.');
        }

        $pemesanan->update(['status' => Pemesanan::STATUS_DIBATALKAN, 'alasan' => 'Dibatalkan oleh customer.']);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Dibatalkan',
            "Pemesanan #{$pemesanan->kode_booking} telah dibatalkan.",
            $pemesanan->id
        );

        return redirect()->route('profile.pemesanan')->with('success', 'Pemesanan berhasil dibatalkan.');
    }
}
