<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RekeningPembayaran;
use Illuminate\Http\Request;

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
        RekeningPembayaran::create($this->validated($request));

        return redirect()->route('admin.rekening.index')->with('success', 'Rekening ditambahkan.');
    }

    public function edit(RekeningPembayaran $rekening)
    {
        return view('admin.rekening.form', compact('rekening'));
    }

    public function update(Request $request, RekeningPembayaran $rekening)
    {
        $rekening->update($this->validated($request));

        return redirect()->route('admin.rekening.index')->with('success', 'Rekening diperbarui.');
    }

    public function destroy(RekeningPembayaran $rekening)
    {
        $rekening->delete();

        return redirect()->route('admin.rekening.index')->with('success', 'Rekening dihapus.');
    }

    public function toggleAktif(RekeningPembayaran $rekening)
    {
        $rekening->update(['is_aktif' => ! $rekening->is_aktif]);

        return back()->with('success', 'Status rekening diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'jenis'       => 'required|in:bank,qris',
            'nama_bank'   => 'nullable|string|max:50',
            'no_rekening' => 'nullable|string|max:30',
            'atas_nama'   => 'nullable|string|max:100',
            'nama_qris'   => 'nullable|string|max:255',
            'is_aktif'    => 'boolean',
        ]);
    }
}
