<?php

use App\Models\Absen;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Peserta;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->peserta = Peserta::factory()->create([
        'nomor_kk' => '3509120101990002', 'nomor_wa' => '081234567890',
        'tanggal_lahir' => '2001-05-15', 'tempat_lahir' => 'Jember', 'jenis_kelamin' => 'Laki-laki',
        'alamat_lengkap' => 'Jl. Contoh', 'pendidikan_terakhir' => 'SMA', 'status_pendidikan' => 'sudah_lulus',
        'pas_foto' => 'pas_foto/a.jpg',
    ]);

    $this->jadwalSendiri = JadwalPelatihan::factory()->create([
        'status' => 'berlangsung',
        'tanggal_mulai' => today()->subDays(7)->toDateString(),
        'tanggal_selesai' => today()->addDays(30)->toDateString(),
        'lokasi_latitude' => null,
        'lokasi_longitude' => null,
    ]);
    KelasPelatihan::factory()->create([
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwalSendiri->id_jadwal,
        'status' => 'terdaftar',
    ]);

    $this->jadwalLain = JadwalPelatihan::factory()->create([
        'status' => 'berlangsung',
        'tanggal_mulai' => today()->subDays(7)->toDateString(),
        'tanggal_selesai' => today()->addDays(30)->toDateString(),
        'lokasi_latitude' => null,
        'lokasi_longitude' => null,
    ]);
});

test('peserta tidak bisa menentukan status kelasnya sendiri saat mendaftar', function () {
    $jadwal = JadwalPelatihan::factory()->create(['status' => 'tersedia']);
    $jadwal->pelatihan->update(['kuota' => 10]);
    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/kelas-pelatihan', [
        'id_jadwal' => $jadwal->id_jadwal,
        'status' => 'lulus',
    ])->assertCreated()->assertJsonPath('data.status', 'terdaftar');

    expect(KelasPelatihan::where('id_jadwal', $jadwal->id_jadwal)->value('status'))->toBe('terdaftar');
});

test('peserta tidak bisa mencatat izin di jadwal yang tidak diikutinya', function () {
    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/absen', [
        'id_jadwal' => $this->jadwalLain->id_jadwal,
        'tanggal' => today()->toDateString(),
        'status_kehadiran' => 'izin',
        'keterangan' => 'Ada keperluan keluarga',
    ])->assertForbidden()->assertJsonPath('message', 'Anda tidak terdaftar di kelas ini.');

    expect(Absen::where('id_jadwal', $this->jadwalLain->id_jadwal)->exists())->toBeFalse();
});

test('peserta tidak bisa presensi hadir di jadwal yang tidak diikutinya', function () {
    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/absen', [
        'id_jadwal' => $this->jadwalLain->id_jadwal,
        'tanggal' => today()->toDateString(),
        'status_kehadiran' => 'hadir',
        'latitude' => -8.15753,
        'longitude' => 113.7229492,
    ])->assertForbidden();

    expect(Absen::where('id_jadwal', $this->jadwalLain->id_jadwal)->exists())->toBeFalse();
});

test('peserta tanpa kelas ditolak saat id_jadwal tidak dikirim', function () {
    $tanpaKelas = Peserta::factory()->create();
    Sanctum::actingAs($tanpaKelas->user);

    $this->postJson('/api/absen', [
        'tanggal' => today()->toDateString(),
        'status_kehadiran' => 'izin',
    ])->assertUnprocessable();

    expect(Absen::where('id_peserta', $tanpaKelas->id_peserta)->exists())->toBeFalse();
});

test('peserta tetap bisa mencatat izin di jadwal yang diikutinya', function () {
    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/absen', [
        'id_jadwal' => $this->jadwalSendiri->id_jadwal,
        'tanggal' => today()->toDateString(),
        'status_kehadiran' => 'izin',
        'keterangan' => 'Ada keperluan keluarga',
    ])->assertCreated();
});
