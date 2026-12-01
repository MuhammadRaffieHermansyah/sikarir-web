<?php

use App\Models\HariLibur;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);

    $this->peserta = Peserta::factory()->create([
        'nomor_kk' => '3509120101990002', 'nomor_wa' => '081234567890',
        'tanggal_lahir' => '2001-05-15', 'tempat_lahir' => 'Jember', 'jenis_kelamin' => 'Laki-laki',
        'alamat_lengkap' => 'Jl. Contoh', 'pendidikan_terakhir' => 'SMA', 'status_pendidikan' => 'sudah_lulus',
        'pas_foto' => 'pas_foto/a.jpg',
    ]);

    $this->jadwalBerjalan = JadwalPelatihan::factory()->create(['status' => 'berlangsung']);
    $this->jadwalBerjalan->pelatihan->update(['nama_pelatihan' => 'Las Listrik']);
    $this->kelasBerjalan = KelasPelatihan::factory()->create([
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwalBerjalan->id_jadwal,
        'status' => 'aktif',
    ]);

    $this->jadwalBaru = JadwalPelatihan::factory()->create(['status' => 'tersedia']);
    $this->jadwalBaru->pelatihan->update(['kuota' => 10]);
});

test('peserta yang masih mengikuti pelatihan ditolak mendaftar pelatihan lain', function () {
    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/kelas-pelatihan', ['id_jadwal' => $this->jadwalBaru->id_jadwal])
        ->assertUnprocessable()
        ->assertJsonPath('message', fn (string $pesan) => str_contains($pesan, 'Las Listrik'));

    expect(KelasPelatihan::where('id_jadwal', $this->jadwalBaru->id_jadwal)->exists())->toBeFalse();
});

test('peserta boleh mendaftar lagi setelah pelatihan sebelumnya lulus atau jadwalnya selesai', function (string $kondisi) {
    if ($kondisi === 'lulus') {
        $this->kelasBerjalan->update(['status' => 'lulus']);
    } else {
        $this->jadwalBerjalan->update(['status' => 'selesai']);
    }

    Sanctum::actingAs($this->peserta->user);

    $this->postJson('/api/kelas-pelatihan', ['id_jadwal' => $this->jadwalBaru->id_jadwal])
        ->assertCreated();
})->with(['lulus', 'jadwal selesai']);

test('admin tidak bisa mendaftarkan peserta yang masih mengikuti pelatihan lain', function () {
    $this->actingAs($this->admin)->post(route('kelas-pelatihan.store'), [
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwalBaru->id_jadwal,
    ])->assertSessionHasErrors('error');

    expect(KelasPelatihan::where('id_jadwal', $this->jadwalBaru->id_jadwal)->exists())->toBeFalse();
});

test('admin tidak bisa mengaktifkan kembali kelas lama bila peserta sedang mengikuti pelatihan lain', function () {
    $kelasLama = KelasPelatihan::factory()->create([
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwalBaru->id_jadwal,
        'status' => 'tidak lulus',
    ]);

    $this->actingAs($this->admin)->put(route('kelas-pelatihan.update', $kelasLama->id_kelas), [
        'id_peserta' => $this->peserta->id_peserta,
        'id_jadwal' => $this->jadwalBaru->id_jadwal,
        'status' => 'aktif',
    ])->assertSessionHasErrors('error');

    expect($kelasLama->fresh()->status)->toBe('tidak lulus');
});

test('hari libur dalam periode jadwal tercatat di tabel pivot dan ikut berubah saat tanggal diubah', function () {
    $liburDalam = HariLibur::create(['tanggal' => '2027-03-10', 'keterangan' => 'Libur Uji Dalam']);
    $liburLuar = HariLibur::create(['tanggal' => '2027-05-01', 'keterangan' => 'Libur Uji Luar']);

    $jadwal = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => '2027-03-01',
        'tanggal_selesai' => '2027-03-31',
        'status' => 'tersedia',
    ]);

    expect($jadwal->hariLibur()->pluck('hari_libur.id')->all())->toBe([$liburDalam->id]);

    $jadwal->update(['tanggal_selesai' => '2027-05-05']);

    expect($jadwal->hariLibur()->pluck('hari_libur.id')->all())->toBe([$liburDalam->id, $liburLuar->id]);

    $this->actingAs($this->admin)->get(route('jadwal-pelatihan.show', $jadwal->id_jadwal))
        ->assertOk()
        ->assertSee('Libur Uji Dalam');
});

test('kolom id_admin sudah dibuang dari tabel peserta, program pelatihan, dan sertifikat', function () {
    expect(Schema::hasColumn('pesertas', 'id_admin'))->toBeFalse()
        ->and(Schema::hasColumn('daftar_pelatihan', 'id_admin'))->toBeFalse()
        ->and(Schema::hasColumn('sertifikats', 'id_admin'))->toBeFalse();
});
