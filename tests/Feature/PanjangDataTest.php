<?php

use App\Models\Mitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Kolom daftar_lowongan: judul_lowongan varchar(100), lokasi varchar(150).
 * Validasi harus menolak input lebih panjang supaya MySQL tidak gagal dengan error 500.
 */
function dataLowongan(array $ubah = []): array
{
    return array_merge([
        'judul_lowongan' => 'Operator Produksi',
        'lokasi' => 'Jember',
        'deskripsi' => 'Mengoperasikan mesin produksi.',
        'kualifikasi' => 'Minimal SMK.',
        'tanggal_posting' => '2026-12-01',
        'status' => 'aktif',
    ], $ubah);
}

test('web menolak lokasi lowongan lebih dari 150 karakter', function () {
    $user = User::factory()->mitra()->create();
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => true]);

    $this->actingAs($user)
        ->post(route('lowongan.store'), dataLowongan(['lokasi' => str_repeat('a', 151)]))
        ->assertSessionHasErrors('lokasi');

    $this->assertDatabaseCount('daftar_lowongan', 0);
});

test('api menolak judul lowongan lebih dari 100 karakter dan lokasi lebih dari 150 karakter', function () {
    $user = User::factory()->mitra()->create();
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => true]);
    Sanctum::actingAs($user);

    $this->postJson('/api/lowongan', dataLowongan([
        'judul_lowongan' => str_repeat('a', 101),
        'lokasi' => str_repeat('b', 151),
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['judul_lowongan', 'lokasi']);

    $this->assertDatabaseCount('daftar_lowongan', 0);
});

test('api menerima judul dan lokasi lowongan tepat di batas panjang kolom', function () {
    $user = User::factory()->mitra()->create();
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => true]);
    Sanctum::actingAs($user);

    $this->postJson('/api/lowongan', dataLowongan([
        'judul_lowongan' => str_repeat('a', 100),
        'lokasi' => str_repeat('b', 150),
    ]))->assertCreated();
});
