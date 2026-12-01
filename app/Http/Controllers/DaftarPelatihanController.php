<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RekapKehadiran;
use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\DurasiPelatihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DaftarPelatihanController extends Controller
{
    use RekapKehadiran;

    public function index(Request $request): View
    {
        $query = DaftarPelatihan::with(['durasi']);

        // Filter Pencarian Keyword (Nama Pelatihan atau Deskripsi)
        if ($request->filled('search')) {
            $like = $this->likePattern($request->string('search')->toString());
            $query->where(function ($q) use ($like) {
                $q->where('nama_pelatihan', 'like', $like)
                    ->orWhere('deskripsi_pelatihan', 'like', $like);
            });
        }

        // Paginate data & tahan URL parameter
        $pelatihans = $query->latest('id_pelatihan')
            ->paginate(10)
            ->withQueryString();

        return view('pelatihan.index', compact('pelatihans'));
    }

    public function create(): View
    {
        $durations = DurasiPelatihan::orderBy('hari')->get();

        return view('pelatihan.create', compact('durations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pelatihan' => 'required|unique:daftar_pelatihan,nama_pelatihan|string|max:100|regex:/^[\pL\pN\s().,&\/+\-]+$/u',
            'deskripsi_pelatihan' => 'nullable|string',
            'kuota' => 'required|integer|min:1',
            'id_durasi' => 'nullable|exists:durasi_pelatihan,id_durasi',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_pelatihan.required' => 'Nama kejuruan / program pelatihan wajib diisi.',
            'nama_pelatihan.unique' => 'Nama kejuruan / program pelatihan sudah ada.',
            'nama_pelatihan.max' => 'Nama kejuruan / program pelatihan maksimal 70 karakter.',
            'kuota.required' => 'Kapasitas kuota peserta wajib ditentukan.',
            'kuota.min' => 'Kuota minimal 1 orang peserta.',
            'nama_pelatihan.regex' => 'Nama kejuruan / program pelatihan hanya boleh berisi huruf, angka, spasi, dan tanda ( ) . , & / + -.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->storeImage($request->file('gambar'), 'pelatihan', 1280, 1280, 640);
        }
        DaftarPelatihan::create($validated);

        return redirect()->route('pelatihan.index')->with('success', 'Program kejuruan pelatihan vokasi berhasil ditambahkan.');
    }

    public function show(Request $request, int $id): View
    {
        $pelatihan = DaftarPelatihan::with(['durasi', 'jadwal.angkatan', 'jadwal.ruanganWorkshop', 'jadwal.kelas.peserta.user'])->findOrFail($id);

        // Rekap absensi per program hanya untuk admin BLK, dengan filter angkatan.
        $rekap = [];
        if ($request->user()?->role === 'admin_blk') {
            $idAngkatan = $request->validate([
                'id_angkatan' => 'nullable|integer|exists:angkatan,id_angkatan',
            ])['id_angkatan'] ?? null;

            $rekap = $this->buildRekap(['id_pelatihan' => $pelatihan->id_pelatihan, 'id_angkatan' => $idAngkatan]) + [
                'angkatanProgram' => Angkatan::whereIn('id_angkatan', $pelatihan->jadwal->pluck('id_angkatan'))
                    ->orderByDesc('tahun')
                    ->orderBy('nama')
                    ->get(['id_angkatan', 'nama']),
            ];
        }

        return view('pelatihan.show', compact('pelatihan') + $rekap);
    }

    public function edit(int $id): View
    {
        $pelatihan = DaftarPelatihan::with('durasi')->findOrFail($id);
        $durations = DurasiPelatihan::orderBy('hari')->get();

        return view('pelatihan.edit', compact('pelatihan', 'durations'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $pelatihan = DaftarPelatihan::findOrFail($id);

        $validated = $request->validate([
            'nama_pelatihan' => 'required|string|max:100|regex:/^[\pL\pN\s().,&\/+\-]+$/u',
            'deskripsi_pelatihan' => 'nullable|string',
            'kuota' => 'required|integer|min:1',
            'id_durasi' => 'nullable|exists:durasi_pelatihan,id_durasi',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_pelatihan.required' => 'Nama kejuruan / program pelatihan wajib diisi.',
            'nama_pelatihan.max' => 'Nama kejuruan / program pelatihan maksimal 70 karakter.',
            'kuota.required' => 'Kapasitas kuota peserta wajib ditentukan.',
            'kuota.min' => 'Kuota minimal 1 orang peserta.',
            'nama_pelatihan.regex' => 'Nama kejuruan / program pelatihan hanya boleh berisi huruf, angka, spasi, dan tanda ( ) . , & / + -.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if ($request->hasFile('gambar')) {
            if ($pelatihan->gambar) {
                $this->deleteImage($pelatihan->gambar);
            }
            $validated['gambar'] = $this->storeImage($request->file('gambar'), 'pelatihan', 1280, 1280, 640);
        } elseif ($request->boolean('hapus_gambar') && $pelatihan->gambar) {
            $this->deleteImage($pelatihan->gambar);
            $validated['gambar'] = null;
        }

        $pelatihan->update($validated);

        return redirect()->route('pelatihan.index')->with('success', 'Program kejuruan pelatihan vokasi berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $pelatihan = DaftarPelatihan::findOrFail($id);
        if ($pelatihan->gambar) {
            $this->deleteImage($pelatihan->gambar);
        }
        $pelatihan->delete();

        return redirect()->route('pelatihan.index')->with('success', 'Program kejuruan pelatihan vokasi berhasil dihapus.');

    }
}
