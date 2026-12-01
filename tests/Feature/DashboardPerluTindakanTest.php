<?php

use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\Mitra;
use App\Models\Peserta;
use App\Models\Sertifikat;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->adminBlk()->create();
});

/**
 * @return array<string, array{total: int, baris: list<array{label: string, keterangan: string, url: string, aksi: string}>}>
 */
function perluTindakanAdmin(User $admin): array
{
    $response = test()->actingAs($admin)->get(route('dashboard'))->assertOk();

    return collect($response->viewData('perluTindakan'))->keyBy('kunci')->all();
}

function jadwalBerakhir(array $atribut = []): JadwalPelatihan
{
    return JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->subDays(40)->toDateString(),
        'tanggal_selesai' => today()->subDays(10)->toDateString(),
        'status' => 'selesai',
        ...$atribut,
    ]);
}

test('dashboard admin tanpa tugas menampilkan semua beres', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Perlu Tindakan')
        ->assertSee('Semua beres')
        ->assertDontSee('Navigasi Modul Utama');
});

test('mitra pending muncul dengan tautan tinjau, yang terverifikasi atau ditolak tidak', function () {
    $pending = Mitra::factory()->create(['is_verified' => false, 'ditolak_at' => null, 'nama_perusahaan' => 'PT Menunggu']);
    Mitra::factory()->create(['is_verified' => true, 'nama_perusahaan' => 'PT Sudah']);
    Mitra::factory()->create(['is_verified' => false, 'ditolak_at' => now(), 'nama_perusahaan' => 'PT Ditolak']);

    $grup = perluTindakanAdmin($this->admin)['mitra'];

    expect($grup['total'])->toBe(1)
        ->and($grup['baris'][0]['label'])->toBe('PT Menunggu')
        ->and($grup['baris'][0]['url'])->toBe(route('mitras.show', $pending));
});

test('jadwal yang tanggalnya lewat tapi statusnya belum diubah muncul', function () {
    $belumMulai = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->subDay()->toDateString(),
        'tanggal_selesai' => today()->addDays(20)->toDateString(),
        'status' => 'tersedia',
    ]);
    $belumSelesai = jadwalBerakhir(['status' => 'berlangsung']);
    jadwalBerakhir();
    JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->subDay()->toDateString(),
        'tanggal_selesai' => today()->addDays(20)->toDateString(),
        'status' => 'berlangsung',
    ]);

    $grup = perluTindakanAdmin($this->admin)['status_jadwal'];

    expect($grup['total'])->toBe(2)
        ->and(collect($grup['baris'])->pluck('url')->all())->toEqualCanonicalizing([
            route('jadwal-pelatihan.edit', $belumMulai),
            route('jadwal-pelatihan.edit', $belumSelesai),
        ]);
});

test('peserta yang pelatihannya berakhir tapi masih aktif perlu ditetapkan kelulusannya', function () {
    $jadwal = jadwalBerakhir();
    $aktif = KelasPelatihan::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'aktif']);
    KelasPelatihan::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'lulus']);
    KelasPelatihan::factory()->create([
        'id_jadwal' => JadwalPelatihan::factory()->create(['tanggal_selesai' => today()->addDays(5)->toDateString()]),
        'status' => 'aktif',
    ]);

    $grup = perluTindakanAdmin($this->admin)['kelulusan'];

    expect($grup['total'])->toBe(1)
        ->and($grup['baris'][0]['url'])->toBe(route('kelas-pelatihan.edit', $aktif));
});

test('peserta lulus tanpa sertifikat muncul dan tautannya mengisi form sertifikat', function () {
    $jadwal = jadwalBerakhir();
    $peserta = Peserta::factory()->create(['nama' => 'Budi Lulus']);
    KelasPelatihan::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'id_peserta' => $peserta->id_peserta, 'status' => 'lulus']);
    $sudah = KelasPelatihan::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'status' => 'lulus']);
    Sertifikat::factory()->create(['id_jadwal' => $jadwal->id_jadwal, 'id_peserta' => $sudah->id_peserta]);

    $grup = perluTindakanAdmin($this->admin)['sertifikat'];
    $url = route('sertifikat.create', ['id_peserta' => $peserta->id_peserta, 'id_jadwal' => $jadwal->id_jadwal]);

    expect($grup['total'])->toBe(1)
        ->and($grup['baris'][0]['label'])->toBe('Budi Lulus')
        ->and($grup['baris'][0]['url'])->toBe($url);

    $this->get($url)
        ->assertOk()
        ->assertSee('value="'.$peserta->id_peserta.'" selected', false)
        ->assertSee('value="'.$jadwal->id_jadwal.'" selected', false);
});

test('jadwal yang mulai dalam 7 hari tanpa peserta muncul', function () {
    $kosong = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->addDays(3)->toDateString(),
        'tanggal_selesai' => today()->addDays(30)->toDateString(),
        'status' => 'tersedia',
    ]);
    $berisi = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->addDays(3)->toDateString(),
        'tanggal_selesai' => today()->addDays(30)->toDateString(),
        'status' => 'tersedia',
    ]);
    KelasPelatihan::factory()->create(['id_jadwal' => $berisi->id_jadwal, 'status' => 'terdaftar']);
    JadwalPelatihan::factory()->create([
        'tanggal_mulai' => today()->addDays(20)->toDateString(),
        'tanggal_selesai' => today()->addDays(50)->toDateString(),
        'status' => 'tersedia',
    ]);

    $grup = perluTindakanAdmin($this->admin)['jadwal_kosong'];

    expect($grup['total'])->toBe(1)
        ->and($grup['baris'][0]['url'])->toBe(route('jadwal-pelatihan.show', $kosong));
});

test('panel menampilkan paling banyak lima baris dan tautan lihat semua', function () {
    Mitra::factory()->count(7)->create(['is_verified' => false, 'ditolak_at' => null]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Mitra menunggu verifikasi')
        ->assertSee('Lihat semua 7')
        ->assertViewHas('perluTindakan', fn (array $grup): bool => count($grup[0]['baris']) === 5);
});
