<?php

use Illuminate\Support\Facades\File;

test('halaman daftar mengarahkan peserta ke aplikasi mobile dan mitra ke form mitra', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Daftar lewat aplikasi siKarir')
        ->assertSee(route('register.mitra'))
        ->assertDontSee('name="password_confirmation"', false);
});

test('akun peserta tidak bisa dibuat lewat web', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertMethodNotAllowed();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});

test('halaman daftar menampilkan tombol unduh aplikasi bila link diatur', function () {
    config(['blk.aplikasi.apk_url' => 'https://contoh.test/sikarir.apk']);

    $this->get('/register')
        ->assertOk()
        ->assertSee('Unduh Aplikasi (Android)')
        ->assertSee('https://contoh.test/sikarir.apk', false);
});

test('halaman daftar menyembunyikan tombol unduh bila link dan file apk tidak ada', function () {
    config([
        'blk.aplikasi.apk_url' => null,
        'blk.aplikasi.apk_dir' => 'download-uji-kosong',
    ]);

    $this->get('/register')
        ->assertOk()
        ->assertDontSee('Unduh Aplikasi (Android)')
        ->assertSee('Link unduh belum tersedia');
});

test('halaman daftar memakai apk terbaru di folder download walau namanya bebas', function () {
    $dir = public_path('download-uji');
    File::ensureDirectoryExists($dir);
    File::put($dir.'/lama.apk', 'lama');
    touch($dir.'/lama.apk', now()->subDay()->timestamp);
    File::put($dir.'/app-release.apk', 'baru');

    config([
        'blk.aplikasi.apk_url' => null,
        'blk.aplikasi.apk_dir' => 'download-uji',
    ]);

    try {
        $this->get('/register')
            ->assertOk()
            ->assertSee(asset('download-uji/app-release.apk'), false)
            ->assertSee('download="siKarir.apk"', false);
    } finally {
        File::deleteDirectory($dir);
    }
});
