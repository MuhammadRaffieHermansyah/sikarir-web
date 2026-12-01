<?php

namespace Database\Seeders;

use App\Models\BidangKeahlian;
use App\Models\Instruktur;
use Illuminate\Database\Seeder;

class InstrukturSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $instrukturs = [
            ['nama' => 'Bambang Hermanto', 'bidang' => ['Teknik Kendaraan Ringan', 'Teknik Mesin']],
            ['nama' => 'Siti Aminah', 'bidang' => ['Teknik Komputer dan Jaringan']],
            ['nama' => 'Dedi Susanto', 'bidang' => ['Rekayasa Perangkat Lunak', 'Multimedia', 'Teknik Komputer dan Jaringan']],
            ['nama' => 'Rina Wulandari', 'bidang' => ['Desain Grafis', 'Multimedia']],
            ['nama' => 'Ahmad Fauzi', 'bidang' => ['Administrasi Perkantoran', 'Akuntansi']],
            ['nama' => 'Dewi Lestari', 'bidang' => ['Akuntansi']],
            ['nama' => 'Hendra Gunawan', 'bidang' => ['Teknik Elektro']],
            ['nama' => 'Nurul Hidayah', 'bidang' => ['Multimedia', 'Desain Grafis']],
            ['nama' => 'Agus Prasetyo', 'bidang' => ['Teknik Mesin', 'Teknik Las']],
            ['nama' => 'Maya Sari', 'bidang' => ['Bahasa Inggris']],
        ];

        foreach ($instrukturs as $instruktur) {
            $model = Instruktur::firstOrCreate(['nama' => $instruktur['nama']]);

            if ($model->bidangKeahlian()->doesntExist()) {
                $model->simpanBidangKeahlian(
                    collect($instruktur['bidang'])
                        ->map(fn (string $nama): int => BidangKeahlian::firstOrCreate(['nama' => $nama])->id)
                        ->all()
                );
            }
        }
    }
}
