<?php

namespace App\Http\Controllers;

use App\Models\BidangKeahlian;
use App\Models\Instruktur;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin BLK membuat akun instruktur. Setiap instruktur punya akun login (role instruktur)
 * dengan sandi sementara yang ditampilkan sekali dan wajib diganti saat login pertama.
 */
class InstrukturController extends Controller
{
    public function index(Request $request): View
    {
        $query = Instruktur::with(['user:id,email', 'bidangKeahlian:id,nama'])->withCount('jadwal');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhereHas('bidangKeahlian', fn ($bidang) => $bidang->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%"));
            });
        }

        $instrukturs = $query->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $jumlahBidangTerpakai = BidangKeahlian::has('instruktur')->count();

        return view('instruktur.index', compact('instrukturs', 'jumlahBidangTerpakai'));
    }

    public function create(): View
    {
        $bidangKeahlians = BidangKeahlian::orderBy('nama')->get();

        return view('instruktur.create', compact('bidangKeahlians'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                ...$this->aturanData(),
                'nama' => ['required', 'string', 'max:150', 'regex:/^[\pL\s.,\x27\-]+$/u', 'unique:instruktur,nama'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ],
            $this->pesanValidasi(),
        );
        $this->pastikanBidangTidakGanda($validated['bidang_keahlian']);

        $sandiSementara = Hash::make('password');

        $instruktur = DB::transaction(function () use ($validated, $sandiSementara): Instruktur {
            $user = $this->buatAkun($validated['email'], $sandiSementara);

            $instruktur = Instruktur::create([
                ...collect($validated)->except(['email', 'bidang_keahlian'])->all(),
                'id_user' => $user->id,
            ]);
            $instruktur->simpanBidangKeahlian($validated['bidang_keahlian']);

            return $instruktur;
        });

        return redirect()->route('instruktur.show', $instruktur->id)
            ->with('sandi_sementara', ['email' => $validated['email'], 'sandi' => $sandiSementara])
            ->with('success', 'Akun instruktur berhasil dibuat. Serahkan email dan sandi sementara kepada instruktur.');
    }

    public function show(int $id): View
    {
        $instruktur = Instruktur::with(['jadwal.pelatihan', 'user', 'bidangKeahlian'])->findOrFail($id);

        return view('instruktur.show', compact('instruktur'));
    }

    public function edit(int $id): View
    {
        $instruktur = Instruktur::with(['user', 'bidangKeahlian'])->findOrFail($id);
        $bidangKeahlians = BidangKeahlian::orderBy('nama')->get();

        return view('instruktur.edit', compact('instruktur', 'bidangKeahlians'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $instruktur = Instruktur::with('user')->findOrFail($id);

        $validated = $request->validate(
            [
                ...$this->aturanData(),
                'nama' => ['required', 'string', 'max:150', 'regex:/^[\pL\s.,\x27\-]+$/u'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($instruktur->id_user)],
            ],
            $this->pesanValidasi(),
        );
        $this->pastikanBidangTidakGanda($validated['bidang_keahlian']);

        $sandiSementara = $instruktur->user === null ? Str::password(10, symbols: false) : null;

        DB::transaction(function () use ($instruktur, $validated, $sandiSementara): void {
            $data = collect($validated)->except(['email', 'bidang_keahlian'])->all();

            if ($sandiSementara !== null) {
                $data['id_user'] = $this->buatAkun($validated['email'], $sandiSementara)->id;
            } else {
                $instruktur->user->update(['email' => $validated['email']]);
            }

            $instruktur->update($data);
            $instruktur->simpanBidangKeahlian($validated['bidang_keahlian']);
        });

        if ($sandiSementara !== null) {
            return redirect()->route('instruktur.show', $instruktur->id)
                ->with('sandi_sementara', ['email' => $validated['email'], 'sandi' => $sandiSementara])
                ->with('success', 'Data instruktur diperbarui dan akun login berhasil dibuat.');
        }

        return redirect()->route('instruktur.index')->with('success', 'Data instruktur berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $instruktur = Instruktur::with('user')->findOrFail($id);

        DB::transaction(function () use ($instruktur): void {
            $user = $instruktur->user;
            $instruktur->delete();

            if ($user !== null) {
                $user->tokens()->delete();
                $user->delete();
            }
        });

        return redirect()->route('instruktur.index')->with('success', 'Instruktur beserta akunnya berhasil dihapus.');
    }

    protected function buatAkun(string $email, string $sandiSementara): User
    {
        return User::create([
            'email' => $email,
            'password' => $sandiSementara,
            'role' => 'instruktur',
            'must_change_password' => true,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function aturanData(): array
    {
        return [
            'nomor_wa' => ['nullable', 'regex:/^[0-9]{8,15}$/'],
            'bidang_keahlian' => ['required', 'array', 'max:'.Instruktur::MAKS_BIDANG],
            'bidang_keahlian.0' => ['required', 'integer', 'exists:bidang_keahlian,id'],
            'bidang_keahlian.*' => ['nullable', 'integer', 'exists:bidang_keahlian,id'],
        ];
    }

    /**
     * Bidang 1–3 tidak boleh sama.
     *
     * @param  array<int, int|string|null>  $idBidang
     *
     * @throws ValidationException
     */
    protected function pastikanBidangTidakGanda(array $idBidang): void
    {
        $terisi = collect($idBidang)->filter();

        if ($terisi->count() !== $terisi->unique()->count()) {
            throw ValidationException::withMessages([
                'bidang_keahlian' => 'Bidang keahlian 1, 2, dan 3 tidak boleh sama.',
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function pesanValidasi(): array
    {
        return [
            'nama.required' => 'Nama instruktur wajib diisi.',
            'nama.max' => 'Nama instruktur maksimal 150 karakter.',
            'nama.regex' => 'Nama instruktur hanya boleh berisi huruf, spasi, dan tanda . , - \'.',
            'nama.unique' => 'Nama instruktur sudah terdaftar.',
            'email.required' => 'Email login instruktur wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'nomor_wa.regex' => 'Nomor WA hanya angka, 8–15 digit (contoh: 081234567890).',
            'bidang_keahlian.required' => 'Bidang keahlian 1 wajib dipilih.',
            'bidang_keahlian.max' => 'Bidang keahlian maksimal 3.',
            'bidang_keahlian.0.required' => 'Bidang keahlian 1 wajib dipilih.',
            'bidang_keahlian.*.exists' => 'Pilih bidang keahlian dari daftar master data.',
            'bidang_keahlian.*.integer' => 'Pilih bidang keahlian dari daftar master data.',
        ];
    }
}
