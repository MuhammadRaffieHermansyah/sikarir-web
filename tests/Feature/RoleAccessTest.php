<?php

use App\Models\Mitra;
use App\Models\User;

test('guest is redirected to login when accessing role protected route', function () {
    $this->get('/mitras')->assertRedirect('/login');
});

test('admin_blk can access admin only routes', function () {
    $user = User::factory()->create(['role' => 'admin_blk']);
    Mitra::factory()->count(11)->create();

    $this->actingAs($user)
        ->get('/mitras')
        ->assertOk()
        ->assertSee('Navigasi halaman');
});

test('mitra is redirected to dashboard with error when accessing admin only route', function () {
    $user = User::factory()->mitra()->create();
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => true]);

    $this->actingAs($user)
        ->get('/mitras')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', 'Anda tidak memiliki akses ke halaman ini.');
});

test('mitra can access lowongan routes', function () {
    $user = User::factory()->create(['role' => 'mitra']);
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => true]);

    $this->actingAs($user)
        ->get('/lowongan')
        ->assertOk();
});

test('unverified mitra is redirected to dashboard when accessing lowongan routes', function () {
    $user = User::factory()->create(['role' => 'mitra']);
    Mitra::factory()->create(['id_user' => $user->id, 'is_verified' => false]);

    $this->actingAs($user)
        ->get('/lowongan')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', 'Akun mitra Anda masih menunggu verifikasi admin.');
});

test('peserta is logged out from web when accessing lowongan routes', function () {
    $user = User::factory()->create(['role' => 'peserta']);

    $this->actingAs($user)
        ->get('/lowongan')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('peserta can not open absen and sertifikat pages on web', function (string $url) {
    $this->actingAs(User::factory()->create(['role' => 'peserta']))
        ->get($url)
        ->assertRedirect(route('login'));

    $this->assertGuest();
})->with(['/absen/rekap', '/sertifikat']);

test('mitra is redirected to dashboard when accessing absen routes', function () {
    $user = User::factory()->create(['role' => 'mitra']);

    $this->actingAs($user)
        ->get('/absen/rekap')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');
});

test('api request returns json 403 on denied role', function () {
    $user = User::factory()->create(['role' => 'peserta']);

    $this->actingAs($user)
        ->getJson('/mitras')
        ->assertStatus(403)
        ->assertJson(['message' => 'Akses ditolak.']);
});
