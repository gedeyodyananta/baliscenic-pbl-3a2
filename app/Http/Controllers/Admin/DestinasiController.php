<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destinasi;
use App\Models\FotoDestinasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DestinasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Destinasi::withCount(['pemesanan', 'ulasan']);

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where('nama_destinasi', 'like', "%$q%")
                  ->orWhere('lokasi', 'like', "%$q%");
        }

        $destinasi = $query->orderBy('urutan')->orderBy('id_destinasi')->paginate(15)->withQueryString();

        return view('admin.destinasi.index', compact('destinasi'));
    }

    public function create()
    {
        return view('admin.destinasi.form', ['destinasi' => new Destinasi()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Destinasi::buatSlug($data['nama_destinasi']);

        $destinasi = Destinasi::create($data);

        $this->simpanFoto($request, $destinasi->id_destinasi);

        return redirect()->route('admin.destinasi.index')
            ->with('success', 'Destinasi berhasil ditambahkan.');
    }

    public function edit(Destinasi $destinasi)
    {
        $destinasi->load('foto');

        return view('admin.destinasi.form', compact('destinasi'));
    }

    public function update(Request $request, Destinasi $destinasi)
    {
        $data = $this->validated($request);

        // Update slug hanya jika nama berubah
        if ($data['nama_destinasi'] !== $destinasi->nama_destinasi) {
            $base = \Illuminate\Support\Str::slug($data['nama_destinasi']);
            $slug = $base;
            $i    = 1;
            while (Destinasi::where('slug', $slug)->where('id_destinasi', '!=', $destinasi->id_destinasi)->exists()) {
                $slug = "$base-$i";
                $i++;
            }
            $data['slug'] = $slug;
        }

        $destinasi->update($data);

        $this->simpanFoto($request, $destinasi->id_destinasi);

        // Hapus foto yang diminta
        if ($request->filled('hapus_foto')) {
            foreach ((array) $request->hapus_foto as $idFoto) {
                $foto = FotoDestinasi::find($idFoto);
                if ($foto && $foto->id_destinasi === $destinasi->id_destinasi) {
                    Storage::disk('public')->delete($foto->path_foto);
                    $foto->delete();
                }
            }
        }

        return redirect()->route('admin.destinasi.index')
            ->with('success', 'Destinasi berhasil diperbarui.');
    }

    public function destroy(Destinasi $destinasi)
    {
        // Cek ada pemesanan aktif (RESTRICT di DB sudah handle, tapi beri pesan yang baik)
        if ($destinasi->pemesanan()->exists()) {
            return back()->with('error', 'Destinasi tidak dapat dihapus karena memiliki data pemesanan.');
        }

        // Hapus semua foto dari storage
        foreach ($destinasi->foto as $foto) {
            Storage::disk('public')->delete($foto->path_foto);
        }

        $destinasi->delete();

        return redirect()->route('admin.destinasi.index')
            ->with('success', 'Destinasi berhasil dihapus.');
    }

    public function toggleAktif(Destinasi $destinasi)
    {
        $destinasi->update(['is_aktif' => ! $destinasi->is_aktif]);

        return back()->with('success', 'Status destinasi diperbarui.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_destinasi'    => 'required|string|max:150',
            'deskripsi'         => 'nullable|string',
            'lokasi'            => 'nullable|string|max:255',
            'jenis_wisata_alam' => 'nullable|string|max:50',
            'informasi_lainnya' => 'nullable|string',
            'harga_tiket'       => 'required|numeric|min:0',
            'is_aktif'          => 'boolean',
            'urutan'            => 'nullable|integer|min:0',
        ]);
    }

    private function simpanFoto(Request $request, int $idDestinasi): void
    {
        if (! $request->hasFile('foto_baru')) {
            return;
        }

        $urutan = FotoDestinasi::where('id_destinasi', $idDestinasi)->max('urutan') ?? 0;

        foreach ($request->file('foto_baru') as $file) {
            $path = $file->store('destinasi', 'public');
            FotoDestinasi::create([
                'id_destinasi' => $idDestinasi,
                'path_foto'    => $path,
                'urutan'       => ++$urutan,
            ]);
        }
    }
}
