<?php

namespace Database\Factories;

use App\Models\Angkatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Angkatan>
 */
class AngkatanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tahun = (int) now()->format('Y');

        return [
            'nama' => 'Angkatan '.fake()->unique()->numberBetween(1, 99999).' '.$tahun,
            'tahun' => $tahun,
        ];
    }
}
