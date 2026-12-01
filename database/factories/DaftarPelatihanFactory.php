<?php

namespace Database\Factories;

use App\Models\DaftarPelatihan;
use App\Models\DurasiPelatihan;
use Illuminate\Database\Eloquent\Factories\Factory;

class DaftarPelatihanFactory extends Factory
{
    protected $model = DaftarPelatihan::class;

    public function definition(): array
    {
        return [

            'nama_pelatihan' => fake()->randomElement([
                'Pelatihan Web Development',
                'Pelatihan Digital Marketing',
                'Pelatihan Desain Grafis',
                'Pelatihan Microsoft Office',
                'Pelatihan Teknik Komputer',
                'Pelatihan UI/UX Design',
                'Pelatihan Bahasa Inggris',
                'Pelatihan Administrasi Perkantoran',
            ]),

            'deskripsi_pelatihan' => fake()->paragraph(3),

            'id_durasi' => DurasiPelatihan::factory(),

            'kuota' => fake()->numberBetween(10, 30),
        ];
    }
}
