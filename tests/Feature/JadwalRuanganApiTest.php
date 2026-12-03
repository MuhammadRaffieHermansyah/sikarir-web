<?php

use App\Models\JadwalPelatihan;
use App\Models\RuanganWorkshop;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('API jadwal mengirim ruangan workshop untuk ditampilkan di mobile', function () {
    $ruangan = RuanganWorkshop::factory()->create(['nama_ruangan' => 'Ruang Pelatihan 7']);
    $jadwal = JadwalPelatihan::factory()->create(['id_ruangan_workshop' => $ruangan->id]);
    Sanctum::actingAs(User::factory()->create(['role' => 'peserta']));

    $this->getJson('/api/jadwal-pelatihan')
        ->assertOk()
        ->assertJsonPath('data.0.id_ruangan_workshop', $ruangan->id)
        ->assertJsonPath('data.0.tempat', 'Ruang Pelatihan 7')
        ->assertJsonPath('data.0.ruangan_workshop.nama_ruangan', 'Ruang Pelatihan 7');

    $this->getJson("/api/jadwal-pelatihan/{$jadwal->id_jadwal}")
        ->assertOk()
        ->assertJsonPath('data.tempat', 'Ruang Pelatihan 7')
        ->assertJsonPath('data.ruangan_workshop.nama_ruangan', 'Ruang Pelatihan 7');
});
