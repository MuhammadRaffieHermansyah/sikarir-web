<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AngkatanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Angkatan::query()->withCount(['jadwal', 'kelas']);

        if ($request->filled('search')) {
            $like = $this->likePattern($request->string('search')->toString());
            $query->where(fn ($q) => $q->where('nama', 'like', $like)->orWhere('tahun', 'like', $like));
        }

        $angkatans = $query->orderByDesc('tahun')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('angkatan.index', compact('angkatans'));
    }

    public function create(): View
    {
        return view('angkatan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Angkatan::create($request->validate($this->rules(), $this->messages()));

        return redirect()->route('angkatan.index')->with('success', 'Angkatan berhasil ditambahkan.');
    }

    public function show(int $id): RedirectResponse
    {
        return redirect()->route('angkatan.edit', $id);
    }

    public function edit(int $id): View
    {
        $angkatan = Angkatan::withCount(['jadwal', 'kelas'])->findOrFail($id);

        return view('angkatan.edit', compact('angkatan'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $angkatan = Angkatan::findOrFail($id);

        $angkatan->update($request->validate($this->rules($angkatan->id_angkatan), $this->messages()));

        return redirect()->route('angkatan.index')->with('success', 'Angkatan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $angkatan = Angkatan::withCount('jadwal')->findOrFail($id);

        if ($angkatan->jadwal_count > 0) {
            return redirect()->route('angkatan.index')
                ->with('error', "Angkatan \"{$angkatan->nama}\" masih dipakai {$angkatan->jadwal_count} jadwal, tidak bisa dihapus.");
        }

        $angkatan->delete();

        return redirect()->route('angkatan.index')->with('success', 'Angkatan berhasil dihapus.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:50',
                'regex:/^[\pL\pN\s().,\/\-]+$/u',
                Rule::unique('angkatan', 'nama')->ignore($ignoreId, 'id_angkatan'),
            ],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'nama.required' => 'Nama angkatan wajib diisi.',
            'nama.max' => 'Nama angkatan maksimal 50 karakter.',
            'nama.regex' => 'Nama angkatan hanya boleh berisi huruf, angka, spasi, dan tanda baca umum.',
            'nama.unique' => 'Nama angkatan tersebut sudah terdaftar.',
            'tahun.required' => 'Tahun angkatan wajib diisi.',
            'tahun.integer' => 'Tahun angkatan harus berupa angka.',
            'tahun.between' => 'Tahun angkatan harus antara 2000 dan 2100.',
        ];
    }
}
