<?php

use App\Models\Absen;
use App\Models\DaftarPelatihan;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

it('mengirim jumlah pendaftar dan sisa kuota jadwal terbaru di katalog pelatihan', function () {
    $pelatihan = DaftarPelatihan::factory()->create(['kuota' => 10]);
    $jadwalLama = JadwalPelatihan::factory()->create([
        'id_pelatihan' => $pelatihan->id_pelatihan,
        'created_at' => Carbon::parse('2026-10-01'),
    ]);
    $jadwalBaru = JadwalPelatihan::factory()->create([
        'id_pelatihan' => $pelatihan->id_pelatihan,
        'created_at' => Carbon::parse('2026-11-01'),
    ]);
    KelasPelatihan::factory()->count(3)->create(['id_jadwal' => $jadwalBaru->id_jadwal]);
    KelasPelatihan::factory()->count(2)->create(['id_jadwal' => $jadwalLama->id_jadwal]);

    $this->getJson('/api/pelatihan')
        ->assertOk()
        ->assertJsonFragment(['id_pelatihan' => $pelatihan->id_pelatihan, 'terisi' => 3, 'sisa_kuota' => 7]);

    $this->getJson("/api/pelatihan/{$pelatihan->id_pelatihan}")
        ->assertOk()
        ->assertJsonPath('data.terisi', 3)
        ->assertJsonPath('data.sisa_kuota', 7);
});

it('menganggap terisi nol bila pelatihan belum punya jadwal', function () {
    $pelatihan = DaftarPelatihan::factory()->create(['kuota' => 12]);

    $this->getJson("/api/pelatihan/{$pelatihan->id_pelatihan}")
        ->assertOk()
        ->assertJsonPath('data.terisi', 0)
        ->assertJsonPath('data.sisa_kuota', 12);
});

it('mengirim jumlah sesi yang dihadiri peserta di kelas saya dan detail kelas', function () {
    $peserta = Peserta::factory()->create();
    $peserta->user->update(['role' => 'peserta']);
    $jadwal = JadwalPelatihan::factory()->create();
    $kelas = KelasPelatihan::factory()->create([
        'id_peserta' => $peserta->id_peserta,
        'id_jadwal' => $jadwal->id_jadwal,
    ]);

    foreach (['hadir', 'hadir', 'izin'] as $i => $status) {
        Absen::factory()->create([
            'id_peserta' => $peserta->id_peserta,
            'id_jadwal' => $jadwal->id_jadwal,
            'tanggal' => Carbon::parse('2026-11-20')->addDays($i)->toDateString(),
            'status_kehadiran' => $status,
        ]);
    }
    // Kehadiran peserta lain pada jadwal yang sama tidak ikut dihitung.
    Absen::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'status_kehadiran' => 'hadir']);

    Sanctum::actingAs($peserta->user);

    $this->getJson('/api/kelas-pelatihan/me')
        ->assertOk()
        ->assertJsonPath('data.0.sesi_selesai', 2);

    $this->getJson("/api/kelas-pelatihan/{$kelas->id_kelas}")
        ->assertOk()
        ->assertJsonPath('data.sesi_selesai', 2);
});

it('kartu ringkasan kelas di web admin menghitung seluruh data, bukan hanya halaman tabel', function () {
    $jadwal = JadwalPelatihan::factory()->create();
    KelasPelatihan::factory()->count(3)->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'aktif']);
    KelasPelatihan::factory()->count(2)->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'lulus']);
    KelasPelatihan::factory()->count(12)->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'terdaftar']);

    $this->actingAs(User::factory()->adminBlk()->create())
        ->get(route('kelas-pelatihan.index'))
        ->assertOk()
        ->assertViewHas('jumlahPerStatus', fn ($jumlah): bool => (int) $jumlah['aktif'] === 3
            && (int) $jumlah['lulus'] === 2
            && (int) $jumlah['terdaftar'] === 12)
        ->assertSee('3 Siswa')
        ->assertSee('2 Lulus');
});
