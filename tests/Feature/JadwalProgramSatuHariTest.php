<?php

use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\RuanganWorkshop;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
});

function jadwalSatuHari(array $ubah = []): array
{
    $mulai = today()->addDays(14)->toDateString();

    return [
        'id_pelatihan' => DaftarPelatihan::factory()->create()->id_pelatihan,
        'id_angkatan' => Angkatan::factory()->create()->id_angkatan,
        'tanggal_mulai' => $mulai,
        'tanggal_selesai' => $mulai,
        'jam_mulai' => '08:00',
        'jam_selesai' => '16:00',
        'id_instruktur' => Instruktur::factory()->create()->id,
        'id_ruangan_workshop' => RuanganWorkshop::factory()->create()->id,
        'status' => 'tersedia',
        ...$ubah,
    ];
}

test('program 1 hari bisa dibuatkan jadwal dengan tanggal selesai sama dengan tanggal mulai', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalSatuHari())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('jadwal-pelatihan.index'));

    expect(JadwalPelatihan::count())->toBe(1);
});

test('tanggal selesai sebelum tanggal mulai tetap ditolak', function () {
    $this->actingAs($this->admin)
        ->post(route('jadwal-pelatihan.store'), jadwalSatuHari([
            'tanggal_selesai' => today()->addDays(13)->toDateString(),
        ]))
        ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai harus sama atau setelah tanggal mulai.']);

    expect(JadwalPelatihan::count())->toBe(0);
});

test('form jadwal tidak menampilkan teks rusak', function () {
    $this->actingAs($this->admin)
        ->get(route('jadwal-pelatihan.create'))
        ->assertOk()
        ->assertDontSee('â€', false)
        ->assertSee('Dihitung otomatis — melewati Sabtu', false);
});
