<?php

use App\Models\Mitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
});

test('admin menolak mitra wajib mengisi alasan', function () {
    $mitra = Mitra::factory()->create(['is_verified' => false]);

    $this->actingAs($this->admin)
        ->patch(route('mitras.status', $mitra), ['status' => 'ditolak'])
        ->assertSessionHasErrors('alasan_penolakan');

    expect($mitra->fresh()->statusVerifikasi())->toBe(Mitra::STATUS_PENDING);
});

test('mitra yang ditolak melihat alasannya dan tidak bisa mengelola lowongan', function () {
    $mitra = Mitra::factory()->create(['is_verified' => false]);

    $this->actingAs($this->admin)
        ->patch(route('mitras.status', $mitra), ['status' => 'ditolak', 'alasan_penolakan' => 'Surat legalitas tidak terbaca.'])
        ->assertRedirect(route('mitras.show', $mitra));

    expect($mitra->fresh())
        ->statusVerifikasi()->toBe(Mitra::STATUS_DITOLAK)
        ->is_verified->toBeFalse();

    $this->actingAs($mitra->user)->get(route('lowongan.index'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', 'Pengajuan mitra Anda ditolak admin.');

    $this->actingAs($mitra->user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Pengajuan mitra ditolak')
        ->assertSee('Surat legalitas tidak terbaca.');
});

test('mitra terverifikasi bisa dikembalikan ke pending atau ditolak lalu diverifikasi lagi', function () {
    $mitra = Mitra::factory()->create(['is_verified' => true]);

    $this->actingAs($this->admin)->patch(route('mitras.status', $mitra), ['status' => 'pending']);
    expect($mitra->fresh())
        ->statusVerifikasi()->toBe(Mitra::STATUS_PENDING)
        ->verified_at->toBeNull();

    $this->actingAs($this->admin)->patch(route('mitras.status', $mitra), ['status' => 'ditolak', 'alasan_penolakan' => 'Data tidak sesuai.']);
    $this->actingAs($this->admin)->patch(route('mitras.status', $mitra), ['status' => 'terverifikasi']);

    expect($mitra->fresh())
        ->statusVerifikasi()->toBe(Mitra::STATUS_TERVERIFIKASI)
        ->ditolak_at->toBeNull()
        ->alasan_penolakan->toBeNull()
        ->verified_by->toBe($this->admin->id);
});

test('status selain pending, terverifikasi, dan ditolak ditolak validasi', function () {
    $mitra = Mitra::factory()->create(['is_verified' => false]);

    $this->actingAs($this->admin)
        ->patch(route('mitras.status', $mitra), ['status' => 'aktif'])
        ->assertSessionHasErrors('status');
});

test('hanya admin yang bisa mengubah status mitra', function () {
    $mitra = Mitra::factory()->create(['is_verified' => false]);

    $this->actingAs($mitra->user)
        ->patch(route('mitras.status', $mitra), ['status' => 'terverifikasi'])
        ->assertRedirect();

    expect($mitra->fresh()->is_verified)->toBeFalse();
});

test('daftar mitra menampilkan status dan bisa difilter', function () {
    Mitra::factory()->create(['is_verified' => true, 'nama_perusahaan' => 'PT Sudah Terverifikasi']);
    Mitra::factory()->create(['is_verified' => false, 'nama_perusahaan' => 'PT Masih Pending']);
    Mitra::factory()->create(['is_verified' => false, 'ditolak_at' => now(), 'alasan_penolakan' => 'x', 'nama_perusahaan' => 'PT Sudah Ditolak']);

    $this->actingAs($this->admin)->get(route('mitras.index'))
        ->assertOk()
        ->assertSee(['PT Sudah Terverifikasi', 'PT Masih Pending', 'PT Sudah Ditolak'])
        ->assertDontSee('Tambah Mitra DU/DI');

    $this->actingAs($this->admin)->get(route('mitras.index', ['status' => 'ditolak']))
        ->assertOk()
        ->assertSee('PT Sudah Ditolak')
        ->assertDontSee(['PT Sudah Terverifikasi', 'PT Masih Pending']);

    $this->actingAs($this->admin)->get(route('mitras.index', ['verifikasi' => 'menunggu']))
        ->assertOk()
        ->assertSee('PT Masih Pending')
        ->assertDontSee(['PT Sudah Terverifikasi', 'PT Sudah Ditolak']);
});

test('admin tidak lagi bisa menambah, mengubah, atau menghapus mitra dari web', function () {
    $mitra = Mitra::factory()->create();

    $this->actingAs($this->admin)->get('/mitras/create')->assertNotFound();
    $this->actingAs($this->admin)->get("/mitras/{$mitra->id_mitra}/edit")->assertNotFound();
    $this->actingAs($this->admin)->put("/mitras/{$mitra->id_mitra}", ['nama_perusahaan' => 'Ganti'])->assertMethodNotAllowed();
    $this->actingAs($this->admin)->delete("/mitras/{$mitra->id_mitra}")->assertMethodNotAllowed();

    $this->actingAs($this->admin)->get(route('mitras.show', $mitra))
        ->assertOk()
        ->assertSee('Simpan Status')
        ->assertDontSee('Edit Data Mitra')
        ->assertDontSee('Hapus Mitra');

    expect(Mitra::find($mitra->id_mitra))->not->toBeNull();
});
