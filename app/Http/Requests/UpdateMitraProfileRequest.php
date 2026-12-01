<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Data profil lanjutan yang diisi mitra sendiri dari halaman Profil Akun.
 *
 * Hanya mitra yang sudah diverifikasi admin yang boleh mengirim data ini,
 * sehingga request manual dari akun yang belum diverifikasi ditolak 403.
 * Kolom yang diatur sistem/admin (dokumen, is_verified, verified_*, id_user)
 * tidak ada di rules(), jadi tidak pernah ikut tersimpan.
 */
class UpdateMitraProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->role === 'mitra' && (bool) $user->mitra?->is_verified;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('no_telp')) {
            return;
        }

        $telp = preg_replace('/[\s\-()]/', '', (string) $this->input('no_telp'));
        if (str_starts_with($telp, '+62')) {
            $telp = '0'.substr($telp, 3);
        }

        $this->merge(['no_telp' => $telp]);
    }

    /**
     * Semua kolom boleh kosong agar mitra bisa melengkapi data bertahap;
     * kolom yang masih kosong diingatkan lewat banner di dashboard.
     *
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        $idMitra = $this->user()?->mitra?->id_mitra;
        $teksUmum = 'regex:/^[\pL\pN\s().,&\x27\/+\-]+$/u';
        $teksWilayah = 'regex:/^[\pL\s.,\x27\-]+$/u';

        return [
            'nama_perusahaan' => ['required', 'string', 'max:255', $teksUmum, Rule::unique('mitras', 'nama_perusahaan')->ignore($idMitra, 'id_mitra')],
            'jenis_mitra' => ['nullable', 'string', Rule::in(self::JENIS_MITRA)],
            'bidang_usaha' => ['nullable', 'string', 'max:255', $teksUmum],
            'jabatan_pic' => ['nullable', 'string', 'max:100', $teksUmum],
            'no_telp' => ['nullable', 'string', 'min:10', 'max:13', 'regex:/^[0-9]+$/'],
            'no_izin' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9\s\/.\-]+$/', Rule::unique('mitras', 'no_izin')->ignore($idMitra, 'id_mitra')],
            'provinsi' => ['nullable', 'string', 'max:100', $teksWilayah],
            'kota' => ['nullable', 'string', 'max:100', $teksWilayah],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'logo_perusahaan' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    /**
     * Pilihan jenis kemitraan, sama dengan form mitra di sisi admin.
     *
     * @var list<string>
     */
    public const JENIS_MITRA = [
        'BUMN / BUMD',
        'Perusahaan Swasta Nasional',
        'PMA / Multinasional',
        'Instansi Pemerintah / Lembaga',
        'UMKM / Startup',
    ];

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'nama_perusahaan.unique' => 'Nama perusahaan sudah terdaftar.',
            'nama_perusahaan.regex' => 'Nama perusahaan hanya boleh berisi huruf, angka, spasi, dan tanda baca umum.',
            'jenis_mitra.in' => 'Pilih jenis kemitraan dari daftar.',
            'bidang_usaha.regex' => 'Bidang usaha hanya boleh berisi huruf, angka, spasi, dan tanda baca umum.',
            'jabatan_pic.regex' => 'Jabatan PIC hanya boleh berisi huruf, angka, spasi, dan tanda baca umum.',
            'no_telp.regex' => 'Nomor telepon harus berupa angka.',
            'no_telp.min' => 'Nomor telepon minimal 10 digit.',
            'no_telp.max' => 'Nomor telepon maksimal 13 digit.',
            'no_izin.unique' => 'Nomor izin sudah dipakai mitra lain.',
            'no_izin.regex' => 'Nomor izin hanya boleh berisi huruf, angka, spasi, serta tanda / . -',
            'provinsi.regex' => 'Provinsi hanya boleh berisi huruf, spasi, dan tanda . , - \'.',
            'kota.regex' => 'Kota hanya boleh berisi huruf, spasi, dan tanda . , - \'.',
            'logo_perusahaan.image' => 'File logo harus berupa gambar.',
            'logo_perusahaan.mimes' => 'Format logo yang diizinkan: jpeg, png, jpg, webp.',
            'logo_perusahaan.max' => 'Ukuran file logo maksimal 2MB.',
        ];
    }
}
