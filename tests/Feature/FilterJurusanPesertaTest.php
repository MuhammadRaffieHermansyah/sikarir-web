<?php

use App\Models\Peserta;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->adminBlk()->create();
});

test('dropdown filter jurusan berisi jurusan peserta', function () {
    Peserta::factory()->create(['jurusan' => 'Teknik Las']);
    Peserta::factory()->create(['jurusan' => 'Otomotif']);

    $this->actingAs($this->admin)
        ->get(route('pesertas.index'))
        ->assertOk()
        ->assertSee('<option value="Otomotif"', false)
        ->assertSee('<option value="Teknik Las"', false);
});

test('filter jurusan hanya menampilkan peserta jurusan itu', function () {
    Peserta::factory()->create(['nama' => 'Budi Las', 'jurusan' => 'Teknik Las']);
    Peserta::factory()->create(['nama' => 'Sari Mesin', 'jurusan' => 'Otomotif']);

    $this->actingAs($this->admin)
        ->get(route('pesertas.index', ['jurusan' => 'Teknik Las']))
        ->assertOk()
        ->assertSee('Budi Las')
        ->assertDontSee('Sari Mesin');
});
