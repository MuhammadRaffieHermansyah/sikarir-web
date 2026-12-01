<?php

use App\Models\DaftarPelatihan;
use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
});

test('program pelatihan tidak lagi menyimpan instruktur', function () {
    expect(Schema::hasColumn('daftar_pelatihan', 'id_instruktur'))->toBeFalse();
});

test('form program pelatihan tidak menampilkan instruktur penanggung jawab', function () {
    $pelatihan = DaftarPelatihan::factory()->create();

    $this->actingAs($this->admin)->get(route('pelatihan.create'))
        ->assertOk()
        ->assertDontSee('Instruktur Penanggung Jawab');

    $this->actingAs($this->admin)->get(route('pelatihan.edit', $pelatihan->id_pelatihan))
        ->assertOk()
        ->assertDontSee('Instruktur Penanggung Jawab');
});

test('admin membuat dan mengubah program pelatihan tanpa memilih instruktur', function () {
    $this->actingAs($this->admin)->post(route('pelatihan.store'), [
        'nama_pelatihan' => 'Teknik Las Dasar',
        'kuota' => 10,
    ])->assertSessionHasNoErrors();

    $pelatihan = DaftarPelatihan::where('nama_pelatihan', 'Teknik Las Dasar')->firstOrFail();

    $this->actingAs($this->admin)->put(route('pelatihan.update', $pelatihan->id_pelatihan), [
        'nama_pelatihan' => 'Teknik Las Lanjutan',
        'kuota' => 12,
    ])->assertSessionHasNoErrors();

    expect($pelatihan->fresh()->nama_pelatihan)->toBe('Teknik Las Lanjutan');
});

test('API admin membuat program pelatihan tanpa instruktur', function () {
    $this->actingAs($this->admin, 'sanctum')->postJson('/api/pelatihan', [
        'nama_pelatihan' => 'Teknisi AC',
        'kuota' => 15,
    ])->assertCreated();
});

test('katalog API menampilkan instruktur dari jadwal terbaru', function () {
    $pelatihan = DaftarPelatihan::factory()->create();
    $instrukturLama = Instruktur::factory()->create(['nama' => 'Instruktur Lama']);
    $instrukturBaru = Instruktur::factory()->create(['nama' => 'Instruktur Baru']);

    JadwalPelatihan::factory()->create([
        'id_pelatihan' => $pelatihan->id_pelatihan,
        'id_instruktur' => $instrukturLama->id,
        'created_at' => now()->subMonth(),
    ]);
    JadwalPelatihan::factory()->create([
        'id_pelatihan' => $pelatihan->id_pelatihan,
        'id_instruktur' => $instrukturBaru->id,
    ]);

    $this->getJson('/api/pelatihan')
        ->assertOk()
        ->assertJsonPath('data.0.instruktur.nama', 'Instruktur Baru')
        ->assertJsonMissingPath('data.0.id_instruktur');
});

test('daftar program pelatihan di web tidak lagi menampilkan kolom instruktur', function () {
    $pelatihan = DaftarPelatihan::factory()->create();
    $instruktur = Instruktur::factory()->create(['nama' => 'Dewi Lestari']);
    JadwalPelatihan::factory()->create([
        'id_pelatihan' => $pelatihan->id_pelatihan,
        'id_instruktur' => $instruktur->id,
    ]);

    $this->actingAs($this->admin)->get(route('pelatihan.index'))
        ->assertOk()
        ->assertDontSee('Dewi Lestari');
});
