<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Instruktur punya 1–3 bidang keahlian lewat tabel penghubung (foreign key ke master),
     * menggantikan kolom teks `instruktur.bidang_keahlian`. Kolom `bio` dihapus.
     */
    public function up(): void
    {
        Schema::create('instruktur_bidang_keahlian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_instruktur')->constrained('instruktur')->cascadeOnDelete();
            $table->foreignId('id_bidang_keahlian')->constrained('bidang_keahlian')->restrictOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();

            // Nama indeks ditulis manual: nama otomatis melebihi batas 64 karakter MySQL.
            $table->unique(['id_instruktur', 'id_bidang_keahlian'], 'instruktur_bidang_unik');
            $table->unique(['id_instruktur', 'urutan'], 'instruktur_bidang_urutan_unik');
        });

        $sekarang = now();

        DB::table('instruktur')
            ->whereNotNull('bidang_keahlian')
            ->whereNotIn('bidang_keahlian', ['', '-'])
            ->orderBy('id')
            ->get(['id', 'bidang_keahlian'])
            ->each(function (object $instruktur) use ($sekarang): void {
                $nama = trim($instruktur->bidang_keahlian);

                $idBidang = DB::table('bidang_keahlian')->where('nama', $nama)->value('id')
                    ?? DB::table('bidang_keahlian')->insertGetId([
                        'nama' => $nama,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);

                DB::table('instruktur_bidang_keahlian')->insert([
                    'id_instruktur' => $instruktur->id,
                    'id_bidang_keahlian' => $idBidang,
                    'urutan' => 1,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            });

        Schema::table('instruktur', function (Blueprint $table) {
            $table->dropColumn(['bidang_keahlian', 'bio']);
        });
    }

    public function down(): void
    {
        Schema::table('instruktur', function (Blueprint $table) {
            $table->string('bidang_keahlian')->default('-')->after('nama');
            $table->string('bio', 500)->nullable()->after('nomor_wa');
        });

        DB::table('instruktur_bidang_keahlian')
            ->join('bidang_keahlian', 'bidang_keahlian.id', '=', 'instruktur_bidang_keahlian.id_bidang_keahlian')
            ->where('urutan', 1)
            ->get(['instruktur_bidang_keahlian.id_instruktur', 'bidang_keahlian.nama'])
            ->each(fn (object $baris) => DB::table('instruktur')
                ->where('id', $baris->id_instruktur)
                ->update(['bidang_keahlian' => $baris->nama]));

        Schema::dropIfExists('instruktur_bidang_keahlian');
    }
};
