<?php

use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\RuanganWorkshop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
    $this->ruangan = RuanganWorkshop::factory()->create();
    $this->instruktur = Instruktur::factory()->create();

    $this->jadwalLama = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => '2027-03-01',
        'tanggal_selesai' => '2027-03-20',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'id_ruangan_workshop' => $this->ruangan->id,
        'id_instruktur' => $this->instruktur->id,
        'status' => 'tersedia',
    ]);
});

function jadwalBaru(array $ubah = []): array
{
    return [
        'id_pelatihan' => DaftarPelatihan::factory()->create()->id_pelatihan,
        'id_angkatan' => Angkatan::factory()->create()->id_angkatan,
        'tanggal_mulai' => '2027-03-10',
        'tanggal_selesai' => '2027-03-25',
        'jam_mulai' => '09:00',
        'jam_selesai' => '11:00',
        'id_instruktur' => Instruktur::factory()->create()->id,
        'id_ruangan_workshop' => RuanganWorkshop::factory()->create()->id,
        'status' => 'tersedia',
        ...$ubah,
    ];
}

test('ruangan yang sedang dipakai tidak bisa dipakai jadwal lain yang bentrok', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru(['id_ruangan_workshop' => $this->ruangan->id]))
        ->assertSessionHasErrors('id_ruangan_workshop');

    expect(JadwalPelatihan::count())->toBe(1);
});

test('instruktur tidak bisa mengampu dua jadwal yang bentrok', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru(['id_instruktur' => $this->instruktur->id]))
        ->assertSessionHasErrors('id_instruktur')
        ->assertSessionDoesntHaveErrors('id_ruangan_workshop');
});

test('ruangan yang sama boleh dipakai bila tanggal atau jam tidak beririsan', function (array $ubah) {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru(['id_ruangan_workshop' => $this->ruangan->id, ...$ubah]))
        ->assertSessionHasNoErrors();
})->with([
    'tanggal sesudahnya' => [['tanggal_mulai' => '2027-03-21', 'tanggal_selesai' => '2027-04-10']],
    'jam bersambung (siang)' => [['jam_mulai' => '12:00', 'jam_selesai' => '15:00']],
]);

test('jadwal yang sudah selesai tidak dihitung bentrok', function () {
    $this->jadwalLama->update(['status' => 'selesai']);

    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru(['id_ruangan_workshop' => $this->ruangan->id]))
        ->assertSessionHasNoErrors();
});

test('mengedit jadwal sendiri tidak dianggap bentrok, tapi pindah ke ruangan terpakai ditolak', function () {
    $data = [
        'id_pelatihan' => $this->jadwalLama->id_pelatihan,
        'id_angkatan' => $this->jadwalLama->id_angkatan,
        'tanggal_mulai' => '2027-03-01',
        'tanggal_selesai' => '2027-03-20',
        'jam_mulai' => '08:00',
        'jam_selesai' => '13:00',
        'id_instruktur' => $this->instruktur->id,
        'id_ruangan_workshop' => $this->ruangan->id,
        'status' => 'tersedia',
    ];

    $this->actingAs($this->admin)
        ->put(route('jadwal-pelatihan.update', $this->jadwalLama->id_jadwal), $data)
        ->assertSessionHasNoErrors();

    $lain = JadwalPelatihan::factory()->create(jadwalBaru() + ['id_jadwal' => null]);

    $this->actingAs($this->admin)
        ->put(route('jadwal-pelatihan.update', $lain->id_jadwal), [
            ...jadwalBaru(),
            'id_pelatihan' => $lain->id_pelatihan,
            'id_ruangan_workshop' => $this->ruangan->id,
        ])
        ->assertSessionHasErrors('id_ruangan_workshop');
});

test('ruangan, instruktur, dan jam wajib diisi saat membuat jadwal', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru([
            'id_ruangan_workshop' => '',
            'id_instruktur' => '',
            'jam_mulai' => '',
            'jam_selesai' => '',
        ]))
        ->assertSessionHasErrors(['id_ruangan_workshop', 'id_instruktur', 'jam_mulai', 'jam_selesai']);
});

test('API admin juga menolak ruangan yang bentrok', function () {
    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/jadwal-pelatihan', jadwalBaru(['id_ruangan_workshop' => $this->ruangan->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_ruangan_workshop');
});

test('data demo dari seeder tidak berisi jadwal yang bentrok', function () {
    JadwalPelatihan::query()->delete();
    RuanganWorkshop::query()->delete();
    $this->seed(DatabaseSeeder::class);

    $aktif = JadwalPelatihan::where('status', '!=', 'selesai')->get();
    expect($aktif)->not->toBeEmpty();

    foreach ($aktif as $jadwal) {
        JadwalPelatihan::pastikanTidakBentrok([], $jadwal);
    }
});

test('program yang sama tidak bisa dijadwalkan lagi selama jadwalnya belum berakhir', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru(['id_pelatihan' => $this->jadwalLama->id_pelatihan]))
        ->assertSessionHasErrors('id_pelatihan')
        ->assertSessionDoesntHaveErrors(['id_ruangan_workshop', 'id_instruktur']);

    $this->actingAs($this->admin)
        ->postJson('/api/jadwal-pelatihan', jadwalBaru([
            'id_pelatihan' => $this->jadwalLama->id_pelatihan,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_pelatihan');

    expect(JadwalPelatihan::count())->toBe(1);
});

test('program yang sama boleh dijadwalkan lagi setelah jadwal sebelumnya berakhir atau selesai', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru([
            'id_pelatihan' => $this->jadwalLama->id_pelatihan,
            'tanggal_mulai' => '2027-03-21',
            'tanggal_selesai' => '2027-04-10',
        ]))
        ->assertSessionHasNoErrors();

    $this->jadwalLama->update(['status' => 'selesai']);

    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalBaru([
            'id_pelatihan' => $this->jadwalLama->id_pelatihan,
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-15',
        ]))
        ->assertSessionHasNoErrors();

    expect(JadwalPelatihan::count())->toBe(3);
});

test('memindah jadwal ke program yang sedang berjalan ditolak saat edit', function () {
    $lain = JadwalPelatihan::factory()->create([
        'tanggal_mulai' => '2027-03-05',
        'tanggal_selesai' => '2027-03-12',
        'status' => 'tersedia',
    ]);

    $this->actingAs($this->admin)
        ->patchJson("/api/jadwal-pelatihan/{$lain->id_jadwal}", ['id_pelatihan' => $this->jadwalLama->id_pelatihan])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_pelatihan');
});
