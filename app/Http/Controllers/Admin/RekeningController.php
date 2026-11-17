<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RekeningPembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RekeningController extends Controller
{
    public function index()
    {
        $rekening = RekeningPembayaran::orderBy('jenis')->orderBy('id')->get();

        return view('admin.rekening.index', compact('rekening'));
    }

    public function create()
    {
        return view('admin.rekening.form', ['rekening' => new RekeningPembayaran()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('gambar_qris')) {
            $data['gambar_qris'] = $request->file('gambar_qris')->store('qris', 'public');
        }

        RekeningPembayaran::create($data);

        return redirect()->route('admin.rekening.index')
            ->with('success', 'Rekening ditambahkan.');
    }

    public function edit(RekeningPembayaran $rekening)
    {
        return view('admin.rekening.form', compact('rekening'));
    }

    public function update(Request $request, RekeningPembayaran $rekening)
    {
        $data = $this->validated($request);

        if ($request->hasFile('gambar_qris')) {
            // Hapus gambar lama
            if ($rekening->gambar_qris) {
                Storage::disk('public')->delete($rekening->gambar_qris);
            }
            $data['gambar_qris'] = $request->file('gambar_qris')->store('qris', 'public');
        }

        $rekening->update($data);

        return redirect()->route('admin.rekening.index')
            ->with('success', 'Rekening diperbarui.');
    }

    public function destroy(RekeningPembayaran $rekening)
    {
        if ($rekening->gambar_qris) {
            Storage::disk('public')->delete($rekening->gambar_qris);
        }

        $rekening->delete();

        return redirect()->route('admin.rekening.index')
            ->with('success', 'Rekening dihapus.');
    }

    public function toggleAktif(RekeningPembayaran $rekening)
    {
        $rekening->update(['is_aktif' => ! $rekening->is_aktif]);

        return back()->with('success', 'Status rekening diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'jenis'          => 'required|in:bank,qris',
            'nama_bank'      => 'nullable|string|max:50',
            'nomor_rekening' => 'nullable|string|max:30',
            'atas_nama'      => 'nullable|string|max:100',
            'gambar_qris'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_aktif'       => 'nullable|boolean',
        ]);
    }
}
