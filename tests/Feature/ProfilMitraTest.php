<?php

use App\Models\DaftarLowongan;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Mitra baru hasil pendaftaran: hanya nama perusahaan yang terisi.
 */
function mitraBaru(bool $isVerified): Mitra
{
    return Mitra::factory()->create([
        'is_verified' => $isVerified,
        'nama' => 'Siti Rahma',
        'nama_perusahaan' => 'PT Maju Bersama',
        'jenis_mitra' => null,
        'bidang_usaha' => null,
        'jabatan_pic' => null,
        'no_telp' => null,
        'no_izin' => null,
        'provinsi' => null,
        'kota' => null,
        'alamat' => null,
        'logo_perusahaan' => null,
    ]);
}

function dataPerusahaanLengkap(array $override = []): array
{
    return array_merge([
        'nama_perusahaan' => 'PT Maju Bersama Sejahtera',
        'jenis_mitra' => 'Perusahaan Swasta Nasional',
        'bidang_usaha' => 'Teknologi Informasi',
        'jabatan_pic' => 'Manager HRD',
        'no_telp' => '081234567890',
        'no_izin' => '1234567890123',
        'provinsi' => 'Jawa Timur',
        'kota' => 'Jember',
        'alamat' => 'Jl. Kalimantan No. 37',
    ], $override);
}

test('mitra belum terverifikasi melihat data perusahaan terkunci', function () {
    $mitra = mitraBaru(false);

    $this->actingAs($mitra->user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Akun sedang menunggu verifikasi')
        ->assertDontSee('Simpan Data Perusahaan');
});

test('mitra belum terverifikasi ditolak saat mengirim data lanjutan secara manual', function () {
    $mitra = mitraBaru(false);

    $this->actingAs($mitra->user)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap())
        ->assertForbidden();

    expect($mitra->fresh())
        ->nama_perusahaan->toBe('PT Maju Bersama')
        ->no_telp->toBeNull()
        ->alamat->toBeNull();
});

test('form nama dan email tidak ikut menyimpan data lanjutan mitra', function () {
    $mitra = mitraBaru(false);

    $this->actingAs($mitra->user)
        ->patch(route('profile.update'), [
            'name' => 'Siti Rahma',
            'email' => $mitra->user->email,
            'no_telp' => '081234567890',
            'is_verified' => true,
        ])
        ->assertRedirect(route('profile.edit'));

    expect($mitra->fresh())
        ->no_telp->toBeNull()
        ->is_verified->toBeFalse();
});

test('role selain mitra ditolak', function () {
    $admin = User::factory()->create(['role' => 'admin_blk']);

    $this->actingAs($admin)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap())
        ->assertForbidden();
});

test('mitra terverifikasi dapat melengkapi data perusahaan dan logo', function () {
    Storage::fake('public');
    $mitra = mitraBaru(true);

    $this->actingAs($mitra->user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Simpan Data Perusahaan');

    $this->actingAs($mitra->user)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap([
            'logo_perusahaan' => UploadedFile::fake()->image('logo.png', 300, 300),
            'is_verified' => false,
            'verified_by' => null,
            'surat_legalitas_path' => 'lain.pdf',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $mitra->refresh();

    expect($mitra)
        ->nama_perusahaan->toBe('PT Maju Bersama Sejahtera')
        ->no_telp->toBe('081234567890')
        ->kota->toBe('Jember')
        ->is_verified->toBeTrue()
        ->surat_legalitas_path->not->toBe('lain.pdf')
        ->and($mitra->profilLengkap())->toBeTrue();

    Storage::disk('public')->assertExists($mitra->logo_perusahaan);
});

test('data perusahaan mitra divalidasi', function () {
    $mitra = mitraBaru(true);

    $this->actingAs($mitra->user)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap([
            'no_telp' => 'bukan-angka',
            'jenis_mitra' => 'Asal Isi',
        ]))
        ->assertSessionHasErrors(['no_telp', 'jenis_mitra']);
});

test('banner lengkapi profil tampil bila mitra terverifikasi dan data belum lengkap', function () {
    $mitra = mitraBaru(true);

    $this->actingAs($mitra->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('banner-lengkapi-profil', false)
        ->assertSee('Lengkapi Profil');
});

test('banner lengkapi profil disembunyikan bila data lengkap', function () {
    $mitra = Mitra::factory()->create(['logo_perusahaan' => 'logos/mitras/logo.webp']);

    $this->actingAs($mitra->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('banner-lengkapi-profil', false);
});

test('banner lengkapi profil disembunyikan bila mitra belum terverifikasi', function () {
    $mitra = mitraBaru(false);

    $this->actingAs($mitra->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('banner-lengkapi-profil', false);
});

test('nomor telepon mitra dinormalisasi dari tanda hubung dan +62', function () {
    $mitra = mitraBaru(true);

    $this->actingAs($mitra->user)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap([
            'no_telp' => '+62 812-3456-7890',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($mitra->fresh()->no_telp)->toBe('081234567890');
});

test('mitra dapat menghapus logo perusahaan', function () {
    Storage::fake('public');
    $mitra = mitraBaru(true);
    Storage::disk('public')->put('logos/mitras/old-logo.webp', 'dummy');
    $mitra->update(['logo_perusahaan' => 'logos/mitras/old-logo.webp']);

    $this->actingAs($mitra->user)
        ->patch(route('profile.mitra.update'), dataPerusahaanLengkap([
            'hapus_logo' => '1',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($mitra->fresh()->logo_perusahaan)->toBeNull();
    Storage::disk('public')->assertMissing('logos/mitras/old-logo.webp');
});

test('menghapus akun mitra menutup semua lowongan aktif miliknya', function () {
    $mitra = mitraBaru(true);
    $lowonganAktif = DaftarLowongan::factory()->create([
        'id_mitra' => $mitra->id_mitra,
        'status' => 'aktif',
    ]);
    $lowonganDraft = DaftarLowongan::factory()->create([
        'id_mitra' => $mitra->id_mitra,
        'status' => 'draft',
    ]);

    $this->actingAs($mitra->user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertRedirect('/');

    expect($lowonganAktif->fresh()->status)->toBe('ditutup')
        ->and($lowonganDraft->fresh()->status)->toBe('ditutup');
});

test('logo mitra tampil di navbar, profil, dan halaman lowongan', function () {
    $mitra = Mitra::factory()->create([
        'is_verified' => true,
        'logo_perusahaan' => 'logos/mitras/company-logo.webp',
    ]);
    $lowongan = DaftarLowongan::factory()->create([
        'id_mitra' => $mitra->id_mitra,
        'status' => 'aktif',
        'gambar' => null,
    ]);
    $logoUrl = $mitra->logo_url;

    foreach ([
        route('dashboard'),
        route('profile.edit'),
        route('lowongan.index'),
        route('lowongan.create'),
        route('lowongan.show', $lowongan->id_lowongan),
        route('lowongan.edit', $lowongan->id_lowongan),
        route('lowongan.katalog'),
        route('lowongan.detail', $lowongan->id_lowongan),
    ] as $url) {
        $this->actingAs($mitra->user)
            ->get($url)
            ->assertOk()
            ->assertSee($logoUrl, false);
    }
});
