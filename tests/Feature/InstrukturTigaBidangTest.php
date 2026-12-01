<?php

use App\Models\BidangKeahlian;
use App\Models\Instruktur;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
    $this->boga = BidangKeahlian::factory()->create(['nama' => 'Tata Boga']);
    $this->busana = BidangKeahlian::factory()->create(['nama' => 'Tata Busana']);
    $this->las = BidangKeahlian::factory()->create(['nama' => 'Teknik Las']);
});

function dataTigaBidang(array $bidang, array $ubah = []): array
{
    return [
        'nama' => 'Rina Kartika',
        'email' => 'rina@sikarir.test',
        'bidang_keahlian' => $bidang,
        ...$ubah,
    ];
}

test('admin menyimpan tiga bidang keahlian sesuai urutan', function () {
    $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataTigaBidang([$this->las->id, $this->boga->id, $this->busana->id]))
        ->assertSessionHasNoErrors();

    $instruktur = Instruktur::where('nama', 'Rina Kartika')->firstOrFail();

    expect($instruktur->bidangKeahlian->pluck('nama')->all())->toBe(['Teknik Las', 'Tata Boga', 'Tata Busana'])
        ->and($instruktur->bidangKeahlian->pluck('pivot.urutan')->all())->toBe([1, 2, 3]);
});

test('bidang 2 dan 3 boleh kosong, bidang 1 wajib', function () {
    $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataTigaBidang(['', $this->boga->id, '']))
        ->assertSessionHasErrors('bidang_keahlian.0');

    $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataTigaBidang([$this->boga->id, '', '']))
        ->assertSessionHasNoErrors();

    expect(Instruktur::where('nama', 'Rina Kartika')->firstOrFail()->bidang_keahlian_label)->toBe('Tata Boga');
});

test('bidang keahlian yang sama tidak boleh dipilih dua kali', function () {
    $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataTigaBidang([$this->boga->id, $this->boga->id, '']))
        ->assertSessionHasErrors('bidang_keahlian');

    expect(Instruktur::where('nama', 'Rina Kartika')->exists())->toBeFalse();
});

test('edit instruktur mengganti dan mengurutkan ulang bidang', function () {
    $user = User::factory()->create(['role' => 'instruktur', 'email' => 'rina@sikarir.test']);
    $instruktur = Instruktur::factory()->denganBidang('Tata Boga', 'Tata Busana')->create(['nama' => 'Rina Kartika', 'id_user' => $user->id]);

    $this->actingAs($this->admin)
        ->get(route('instruktur.edit', $instruktur->id))
        ->assertOk()
        ->assertSee('name="bidang_keahlian[2]"', false);

    $this->actingAs($this->admin)
        ->put(route('instruktur.update', $instruktur->id), dataTigaBidang([$this->busana->id, $this->las->id, '']))
        ->assertSessionHasNoErrors();

    expect($instruktur->fresh()->bidang_keahlian_label)->toBe('Tata Busana, Teknik Las');
});

test('daftar dan detail instruktur menampilkan semua bidang', function () {
    $instruktur = Instruktur::factory()->denganBidang('Tata Boga', 'Teknik Las')->create();

    $this->actingAs($this->admin)->get(route('instruktur.index'))
        ->assertSee('Tata Boga')
        ->assertSee('Teknik Las');

    $this->actingAs($this->admin)->get(route('instruktur.show', $instruktur->id))
        ->assertSee('Tata Boga, Teknik Las');
});

test('bidang keahlian disimpan sebagai foreign key, kolom bio dan keahlian dihapus', function () {
    expect(Schema::hasColumn('instruktur', 'bidang_keahlian'))->toBeFalse()
        ->and(Schema::hasColumn('instruktur', 'bio'))->toBeFalse()
        ->and(Schema::hasColumn('instruktur', 'keahlian'))->toBeFalse()
        ->and(Schema::hasTable('instruktur_bidang_keahlian'))->toBeTrue();

    $instruktur = Instruktur::factory()->denganBidang('Tata Boga')->create();

    expect(fn () => DB::table('instruktur_bidang_keahlian')->insert([
        'id_instruktur' => $instruktur->id,
        'id_bidang_keahlian' => 999999,
        'urutan' => 2,
    ]))->toThrow(QueryException::class);
});

test('profil instruktur di API menampilkan daftar bidang tanpa bio', function () {
    $user = User::factory()->create(['role' => 'instruktur']);
    Instruktur::factory()->denganBidang('Tata Boga', 'Teknik Las')->create(['id_user' => $user->id]);
    Sanctum::actingAs($user);

    $this->getJson('/api/instruktur/me')
        ->assertOk()
        ->assertJsonPath('data.bidang_keahlian', ['Tata Boga', 'Teknik Las'])
        ->assertJsonMissingPath('data.bio');
});

test('API admin membuat instruktur dengan id bidang keahlian', function () {
    Sanctum::actingAs($this->admin);

    $this->postJson('/api/instruktur', ['nama' => 'Budi Santoso', 'bidang_keahlian' => [$this->las->id, $this->boga->id]])
        ->assertCreated()
        ->assertJsonPath('data.bidang_keahlian', ['Teknik Las', 'Tata Boga']);

    $this->postJson('/api/instruktur', ['nama' => 'Budi Lain', 'bidang_keahlian' => ['Teknik Las']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('bidang_keahlian.0');
});

test('migrasi memindahkan bidang teks lama ke tabel penghubung', function () {
    $migrasi = require database_path('migrations/2026_12_01_081545_create_instruktur_bidang_keahlian_table.php');
    $migrasi->down();

    $lama = DB::table('instruktur')->insertGetId(['nama' => 'Data Lama', 'bidang_keahlian' => 'Tata Boga']);
    $baru = DB::table('instruktur')->insertGetId(['nama' => 'Bidang Baru', 'bidang_keahlian' => 'Desain Interior']);
    $kosong = DB::table('instruktur')->insertGetId(['nama' => 'Tanpa Bidang', 'bidang_keahlian' => '-']);

    $migrasi->up();

    expect(Instruktur::find($lama)->bidang_keahlian_label)->toBe('Tata Boga')
        ->and(Instruktur::find($baru)->bidang_keahlian_label)->toBe('Desain Interior')
        ->and(BidangKeahlian::where('nama', 'Desain Interior')->exists())->toBeTrue()
        ->and(Instruktur::find($kosong)->bidangKeahlian)->toBeEmpty()
        ->and(BidangKeahlian::where('nama', 'Tata Boga')->count())->toBe(1);
});
