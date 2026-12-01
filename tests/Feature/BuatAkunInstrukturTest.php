<?php

use App\Models\BidangKeahlian;
use App\Models\Instruktur;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin_blk']);
    BidangKeahlian::factory()->create(['nama' => 'Tata Boga']);
});

function dataInstrukturBaru(array $ubah = []): array
{
    return [
        'nama' => 'Rina Kartika',
        'email' => 'rina@sikarir.test',
        'nomor_wa' => '081234567890',
        'bidang_keahlian' => [BidangKeahlian::where('nama', 'Tata Boga')->value('id')],
        ...$ubah,
    ];
}

test('admin membuat akun instruktur yang bisa login di aplikasi', function () {
    $respons = $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataInstrukturBaru());

    $instruktur = Instruktur::where('nama', 'Rina Kartika')->firstOrFail();
    $user = $instruktur->user;

    $respons->assertRedirect(route('instruktur.show', $instruktur->id))
        ->assertSessionHas('sandi_sementara.email', 'rina@sikarir.test');

    expect($user)->not->toBeNull()
        ->and($user->email)->toBe('rina@sikarir.test')
        ->and($user->role)->toBe('instruktur')
        ->and($user->must_change_password)->toBeTrue()
        ->and($instruktur->nomor_wa)->toBe('081234567890');

    $sandi = session('sandi_sementara.sandi');
    expect(Hash::check($sandi, $user->password))->toBeTrue();

    auth()->logout();

    $this->postJson('/api/auth/login', ['email' => 'rina@sikarir.test', 'password' => $sandi])
        ->assertOk();
});

test('sandi sementara tampil sekali di halaman detail instruktur', function () {
    $this->actingAs($this->admin)
        ->followingRedirects()
        ->post(route('instruktur.store'), dataInstrukturBaru())
        ->assertSee('data-testid="sandi-sementara"', false)
        ->assertSee('rina@sikarir.test');
});

test('email instruktur wajib, valid, dan belum dipakai akun lain', function () {
    User::factory()->create(['email' => 'dipakai@sikarir.test']);

    foreach (['', 'bukan-email', 'dipakai@sikarir.test'] as $email) {
        $this->actingAs($this->admin)
            ->post(route('instruktur.store'), dataInstrukturBaru(['email' => $email]))
            ->assertSessionHasErrors('email');
    }

    $this->actingAs($this->admin)
        ->post(route('instruktur.store'), dataInstrukturBaru(['nomor_wa' => '08-abc']))
        ->assertSessionHasErrors('nomor_wa');

    expect(Instruktur::where('nama', 'Rina Kartika')->exists())->toBeFalse();
});

test('admin bisa mengubah email dan nomor WA instruktur', function () {
    $user = User::factory()->create(['role' => 'instruktur', 'email' => 'lama@sikarir.test']);
    $instruktur = Instruktur::factory()->denganBidang('Tata Boga')->create(['id_user' => $user->id]);

    $this->actingAs($this->admin)
        ->put(route('instruktur.update', $instruktur->id), dataInstrukturBaru(['email' => 'baru@sikarir.test', 'nomor_wa' => '089876543210']))
        ->assertRedirect(route('instruktur.index'))
        ->assertSessionMissing('sandi_sementara');

    expect($user->fresh()->email)->toBe('baru@sikarir.test')
        ->and($instruktur->fresh()->nomor_wa)->toBe('089876543210');
});

test('instruktur lama tanpa akun mendapat akun saat admin mengisi email', function () {
    $instruktur = Instruktur::factory()->denganBidang('Tata Boga')->create();

    $this->actingAs($this->admin)
        ->put(route('instruktur.update', $instruktur->id), dataInstrukturBaru(['nama' => $instruktur->nama, 'email' => '']))
        ->assertSessionHasErrors('email');

    $this->actingAs($this->admin)
        ->put(route('instruktur.update', $instruktur->id), dataInstrukturBaru(['nama' => $instruktur->nama]))
        ->assertRedirect(route('instruktur.show', $instruktur->id))
        ->assertSessionHas('sandi_sementara.email', 'rina@sikarir.test');

    expect($instruktur->fresh()->user?->role)->toBe('instruktur');
});

test('menghapus instruktur ikut menghapus akunnya', function () {
    $user = User::factory()->create(['role' => 'instruktur']);
    $instruktur = Instruktur::factory()->create(['id_user' => $user->id]);
    $user->createToken('mobile');

    $this->actingAs($this->admin)
        ->delete(route('instruktur.destroy', $instruktur->id))
        ->assertRedirect(route('instruktur.index'));

    expect(Instruktur::find($instruktur->id))->toBeNull()
        ->and(User::find($user->id))->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

test('daftar dan detail instruktur menampilkan email dan nomor WA', function () {
    $user = User::factory()->create(['role' => 'instruktur', 'email' => 'tampil@sikarir.test']);
    $instruktur = Instruktur::factory()->create(['id_user' => $user->id, 'nomor_wa' => '081111222333']);

    $this->actingAs($this->admin)->get(route('instruktur.index'))
        ->assertSee('tampil@sikarir.test')
        ->assertSee('081111222333');

    $this->actingAs($this->admin)->get(route('instruktur.show', $instruktur->id))
        ->assertSee('tampil@sikarir.test')
        ->assertSee('081111222333');
});
