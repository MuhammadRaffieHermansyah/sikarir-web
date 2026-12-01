<?php

use App\Models\Absen;
use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\JadwalPelatihan;
use App\Models\Peserta;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
});

test('admin bisa menambah, mengubah, dan menghapus angkatan yang belum dipakai', function () {
    $this->actingAs($this->admin)
        ->post(route('angkatan.store'), ['nama' => 'Angkatan I 2026', 'tahun' => 2026])
        ->assertRedirect(route('angkatan.index'));

    $angkatan = Angkatan::where('nama', 'Angkatan I 2026')->firstOrFail();

    $this->put(route('angkatan.update', $angkatan->id_angkatan), ['nama' => 'Angkatan 1 2026', 'tahun' => 2026])
        ->assertSessionHasNoErrors();
    expect($angkatan->fresh()->nama)->toBe('Angkatan 1 2026');

    $this->post(route('angkatan.store'), ['nama' => 'Angkatan 1 2026', 'tahun' => 2026])
        ->assertSessionHasErrors('nama');

    $this->delete(route('angkatan.destroy', $angkatan->id_angkatan))->assertRedirect(route('angkatan.index'));
    expect(Angkatan::find($angkatan->id_angkatan))->toBeNull();
});

test('angkatan yang dipakai jadwal tidak bisa dihapus', function () {
    $jadwal = JadwalPelatihan::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('angkatan.destroy', $jadwal->id_angkatan))
        ->assertSessionHas('error');

    expect(Angkatan::find($jadwal->id_angkatan))->not->toBeNull();
});

test('selain admin tidak bisa membuka master angkatan', function () {
    $this->actingAs(User::factory()->create(['role' => 'mitra']))
        ->get(route('angkatan.index'))
        ->assertRedirect(route('dashboard'));
});

test('daftar jadwal bisa difilter per angkatan', function () {
    $angkatanA = Angkatan::factory()->create();
    $jadwalA = JadwalPelatihan::factory()->create(['id_angkatan' => $angkatanA->id_angkatan]);
    $jadwalB = JadwalPelatihan::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('jadwal-pelatihan.index', ['id_angkatan' => $angkatanA->id_angkatan]))
        ->assertOk()
        ->assertViewHas('jadwals', fn ($jadwals) => $jadwals->pluck('id_jadwal')->all() === [$jadwalA->id_jadwal]);

    expect($jadwalB->id_angkatan)->not->toBe($angkatanA->id_angkatan);
});

test('log presensi web sudah dihapus', function () {
    $this->actingAs($this->admin)->get('/absen')->assertNotFound();
});

test('detail program menampilkan rekap absensi per peserta dan bisa difilter angkatan', function () {
    $pelatihan = DaftarPelatihan::factory()->create();
    $angkatanLama = Angkatan::factory()->create(['nama' => 'Angkatan Lama']);
    $angkatanBaru = Angkatan::factory()->create(['nama' => 'Angkatan Baru']);
    $jadwalLama = JadwalPelatihan::factory()->create(['id_pelatihan' => $pelatihan->id_pelatihan, 'id_angkatan' => $angkatanLama->id_angkatan]);
    $jadwalBaru = JadwalPelatihan::factory()->create(['id_pelatihan' => $pelatihan->id_pelatihan, 'id_angkatan' => $angkatanBaru->id_angkatan]);
    $jadwalProgramLain = JadwalPelatihan::factory()->create(['id_angkatan' => $angkatanBaru->id_angkatan]);

    $pesertaLama = Peserta::factory()->create();
    $pesertaBaru = Peserta::factory()->create();
    $pesertaLain = Peserta::factory()->create();

    foreach (['hadir', 'hadir', 'izin'] as $i => $status) {
        Absen::factory()->create(['id_peserta' => $pesertaLama->id_peserta, 'id_jadwal' => $jadwalLama->id_jadwal, 'tanggal' => '2026-11-0'.($i + 1), 'status_kehadiran' => $status]);
    }
    Absen::factory()->create(['id_peserta' => $pesertaBaru->id_peserta, 'id_jadwal' => $jadwalBaru->id_jadwal, 'tanggal' => '2026-11-05', 'status_kehadiran' => 'hadir']);
    Absen::factory()->create(['id_peserta' => $pesertaLain->id_peserta, 'id_jadwal' => $jadwalProgramLain->id_jadwal, 'tanggal' => '2026-11-05', 'status_kehadiran' => 'hadir']);

    $this->actingAs($this->admin)
        ->get(route('pelatihan.show', $pelatihan->id_pelatihan))
        ->assertOk()
        ->assertSee('Rekap Absensi Program')
        ->assertViewHas('rekapPeserta', function ($rekap) use ($pesertaLama, $pesertaBaru) {
            $lama = $rekap->firstWhere('peserta.id_peserta', $pesertaLama->id_peserta);

            return $rekap->count() === 2
                && $rekap->pluck('peserta.id_peserta')->sort()->values()->all() === collect([$pesertaLama->id_peserta, $pesertaBaru->id_peserta])->sort()->values()->all()
                && $lama->hadir === 2 && $lama->izin === 1 && $lama->total === 3
                && $lama->jadwal->angkatan->nama === 'Angkatan Lama';
        })
        ->assertViewHas('angkatanProgram', fn ($angkatan) => $angkatan->count() === 2);

    $this->get(route('pelatihan.show', [$pelatihan->id_pelatihan, 'id_angkatan' => $angkatanBaru->id_angkatan]))
        ->assertViewHas('rekapPeserta', fn ($rekap) => $rekap->pluck('peserta.id_peserta')->all() === [$pesertaBaru->id_peserta]);
});

test('mitra tidak melihat rekap absensi di detail program', function () {
    $pelatihan = DaftarPelatihan::factory()->create();

    $this->actingAs(User::factory()->create(['role' => 'mitra']))
        ->get(route('pelatihan.show', $pelatihan->id_pelatihan))
        ->assertOk()
        ->assertDontSee('Rekap Absensi Program');
});

test('rekap presensi dan ekspor bisa difilter per angkatan', function () {
    $angkatan = Angkatan::factory()->create();
    $jadwalDipilih = JadwalPelatihan::factory()->create(['id_angkatan' => $angkatan->id_angkatan]);
    $jadwalLain = JadwalPelatihan::factory()->create();
    $dipilih = Absen::factory()->create(['id_jadwal' => $jadwalDipilih->id_jadwal, 'status_kehadiran' => 'hadir']);
    Absen::factory()->create(['id_jadwal' => $jadwalLain->id_jadwal, 'status_kehadiran' => 'hadir']);

    $this->actingAs($this->admin)
        ->get(route('absen.rekap', ['id_angkatan' => $angkatan->id_angkatan]))
        ->assertOk()
        ->assertViewHas('rekapPeserta', fn ($rekap) => $rekap->pluck('peserta.id_peserta')->all() === [$dipilih->id_peserta]);

    $this->get(route('absen.export', ['id_angkatan' => $angkatan->id_angkatan]))->assertOk();
    $this->get(route('absen.cetak', ['id_angkatan' => $angkatan->id_angkatan]))->assertOk()->assertSee($angkatan->nama);
});

test('jadwal baru wajib memilih angkatan', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), [])
        ->assertSessionHasErrors('id_angkatan');
});
