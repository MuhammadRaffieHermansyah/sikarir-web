<?php

use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    // Selasa, 24 November 2026 pukul 07:00 (waktu server).
    $this->travelTo(Carbon\Carbon::parse('2026-11-24 07:00:00'));

    $user = User::factory()->create(['role' => 'instruktur']);
    $instruktur = Instruktur::factory()->create(['id_user' => $user->id]);
    $this->jadwal = JadwalPelatihan::factory()->create([
        'id_instruktur' => $instruktur->id,
        'tanggal_mulai' => '2026-11-20',
        'tanggal_selesai' => '2026-12-10',
        'status' => 'berlangsung',
    ]);
    $this->kelas = KelasPelatihan::factory()->create(['id_jadwal' => $this->jadwal->id_jadwal]);

    Sanctum::actingAs($user);
});

function buatSesiLewatApi(object $test, array $ubah = []): TestResponse
{
    return $test->postJson("/api/kelas-pelatihan/{$test->kelas->id_kelas}/sesi-presensi", [
        'pertemuan_ke' => 1,
        'tanggal' => '2026-11-25',
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
        'radius_meter' => 100,
        ...$ubah,
    ]);
}

test('tanggal sesi harus di dalam rentang jadwal', function (string $tanggal) {
    buatSesiLewatApi($this, ['tanggal' => $tanggal])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tanggal')
        ->assertJsonPath('errors.tanggal.0', 'Tanggal sesi harus di dalam periode jadwal (20 Nov 2026 – 10 Des 2026).');

    expect(SesiPresensi::count())->toBe(0);
})->with([
    'sesudah jadwal selesai' => ['2026-12-11'],
    'jauh setelah jadwal' => ['2027-03-01'],
]);

test('tanggal pertama dan terakhir jadwal boleh dipakai', function () {
    buatSesiLewatApi($this, ['tanggal' => '2026-11-24'])->assertCreated();
    buatSesiLewatApi($this, ['pertemuan_ke' => 2, 'tanggal' => '2026-12-10'])->assertCreated();
});

test('sesi lain di jam yang beririsan pada tanggal yang sama ditolak', function () {
    buatSesiLewatApi($this)->assertCreated();

    buatSesiLewatApi($this, ['pertemuan_ke' => 2, 'jam_mulai' => '10:00', 'jam_selesai' => '14:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jam_mulai')
        ->assertJsonPath('errors.jam_mulai.0', 'Jam sesi bentrok dengan pertemuan ke-1 (08:00–12:00) pada tanggal yang sama.');

    expect(SesiPresensi::count())->toBe(1);
});

test('sesi lain di jam bersambung atau tanggal berbeda boleh', function () {
    buatSesiLewatApi($this)->assertCreated();
    buatSesiLewatApi($this, ['pertemuan_ke' => 2, 'jam_mulai' => '12:00', 'jam_selesai' => '15:00'])->assertCreated();
    buatSesiLewatApi($this, ['pertemuan_ke' => 3, 'tanggal' => '2026-11-26'])->assertCreated();
});
