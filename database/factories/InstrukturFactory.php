<?php

namespace Database\Factories;

use App\Models\BidangKeahlian;
use App\Models\Instruktur;
use Illuminate\Database\Eloquent\Factories\Factory;

class InstrukturFactory extends Factory
{
    protected $model = Instruktur::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
        ];
    }

    /**
     * Beri instruktur bidang keahlian (dibuat di master bila belum ada), urut dari bidang 1.
     */
    public function denganBidang(string ...$namaBidang): static
    {
        return $this->afterCreating(function (Instruktur $instruktur) use ($namaBidang): void {
            $instruktur->simpanBidangKeahlian(
                collect($namaBidang)
                    ->map(fn (string $nama): int => BidangKeahlian::firstOrCreate(['nama' => $nama])->id)
                    ->all()
            );
        });
    }
}
