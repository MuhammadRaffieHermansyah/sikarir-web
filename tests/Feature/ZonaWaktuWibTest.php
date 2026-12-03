<?php

use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Peserta;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

test('aplikasi memakai zona waktu WIB', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

test('sesi hari ini terlihat peserta sebelum pukul 07.00 WIB', function () {
    // 06.30 WIB = 23.30 UTC hari sebelumnya; dengan zona UTC sesi ini dianggap milik besok.
    $this->travelTo(Carbon::parse('2027-03-02 06:30:00', 'Asia/Jakarta'));

    $instruktur = Instruktur::factory()->create(['id_user' => User::factory()->create(['role' => 'instruktur'])->id]);
    $jadwal = JadwalPelatihan::factory()->create([
        'id_instruktur' => $instruktur->id,
        'tanggal_mulai' => '2027-03-01',
        'tanggal_selesai' => '2027-03-20',
    ]);
    $peserta = Peserta::factory()->create();
    $kelas = KelasPelatihan::factory()->create(['id_peserta' => $peserta->id_peserta, 'id_jadwal' => $jadwal->id_jadwal]);
    $sesi = SesiPresensi::create([
        'id_jadwal' => $jadwal->id_jadwal,
        'pertemuan_ke' => 1,
        'tanggal' => '2027-03-02',
        'jam_mulai' => '06:00',
        'jam_selesai' => '09:00',
        'radius_meter' => 100,
        'absen_dibuka' => true,
    ]);

    Sanctum::actingAs($peserta->user);

    $this->getJson("/api/kelas-pelatihan/{$kelas->id_kelas}/sesi-presensi/aktif")
        ->assertOk()
        ->assertJsonPath('data.id_sesi', $sesi->id_sesi);
});
