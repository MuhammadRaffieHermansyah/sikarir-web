<?php

use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Peserta;
use App\Models\SesiPresensi;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    // Selasa, 24 November 2026 pukul 09:30 (waktu server).
    $this->travelTo(Carbon\Carbon::parse('2026-11-24 09:30:00'));

    $this->peserta = Peserta::factory()->create();
    $this->jadwal = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => '2026-11-01',
        'tanggal_selesai' => '2026-12-31',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '15:00:00',
        'status' => 'berlangsung',
    ]);
    KelasPelatihan::factory()->create([
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwal->id_jadwal,
        'status' => 'aktif',
    ]);

    Sanctum::actingAs($this->peserta->user);
});

function hadirDi(object $test, float $lat, float $lng, array $tambahan = []): TestResponse
{
    return $test->postJson('/api/absen', [
        'id_jadwal' => $test->jadwal->id_jadwal,
        'tanggal' => '2026-11-24',
        'status_kehadiran' => 'hadir',
        'latitude' => $lat,
        'longitude' => $lng,
        ...$tambahan,
    ]);
}

test('kolom lokasi jadwal dihapus, API jadwal tetap mengirim titik presensi dari config', function () {
    expect(Schema::hasColumn('jadwal_pelatihan', 'lokasi_latitude'))->toBeFalse()
        ->and(Schema::hasColumn('jadwal_pelatihan', 'lokasi_longitude'))->toBeFalse()
        ->and(Schema::hasColumn('jadwal_pelatihan', 'radius_meter'))->toBeFalse();

    config(['blk.presensi' => ['latitude' => -8.2, 'longitude' => 113.6, 'radius_meter' => 150]]);

    // Data kelas yang dibaca mobile (training_class_model.dart) memuat jadwal mentah.
    $kelas = KelasPelatihan::with('jadwal')->first()->toArray();

    expect($kelas['jadwal']['lokasi_latitude'])->toBe(-8.2)
        ->and($kelas['jadwal']['lokasi_longitude'])->toBe(113.6)
        ->and($kelas['jadwal']['radius_meter'])->toBe(150);
});

test('presensi tanpa sesi memakai titik BLK dari config', function () {
    hadirDi($this, -8.1763, 113.7007)->assertCreated();
});

test('presensi tanpa sesi di luar radius titik config ditolak', function () {
    hadirDi($this, -8.15753, 113.7229492)
        ->assertForbidden()
        ->assertJsonPath('radius_meter', 100);
});

test('titik presensi bisa dipindah lewat config tanpa mengubah jadwal', function () {
    config(['blk.presensi' => ['latitude' => -8.15753, 'longitude' => 113.7229492, 'radius_meter' => 100]]);

    hadirDi($this, -8.1763, 113.7007)->assertForbidden();
    hadirDi($this, -8.15753, 113.7229492)->assertCreated();
});

test('koordinat sesi tetap diutamakan dari titik config', function () {
    $sesi = SesiPresensi::create([
        'id_jadwal' => $this->jadwal->id_jadwal,
        'pertemuan_ke' => 1,
        'tanggal' => '2026-11-24',
        'jam_mulai' => '08:00',
        'jam_selesai' => '15:00',
        'lokasi_latitude' => -8.15753,
        'lokasi_longitude' => 113.7229492,
        'radius_meter' => 50,
        'absen_dibuka' => true,
    ]);

    hadirDi($this, -8.1763, 113.7007, ['id_sesi' => $sesi->id_sesi])->assertForbidden();
    hadirDi($this, -8.15753, 113.7229492, ['id_sesi' => $sesi->id_sesi])->assertCreated();
});
