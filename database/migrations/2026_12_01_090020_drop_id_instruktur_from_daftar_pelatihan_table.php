<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instruktur cukup dicatat di jadwal (yang dipakai presensi dan modul).
 * Instruktur di program pelatihan dihapus supaya tidak ada dua data yang bisa berbeda.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Jadwal lama tanpa instruktur mewarisi instruktur programnya sebelum kolom dibuang.
        DB::table('jadwal_pelatihan')
            ->whereNull('id_instruktur')
            ->update([
                'id_instruktur' => DB::raw('(select daftar_pelatihan.id_instruktur from daftar_pelatihan where daftar_pelatihan.id_pelatihan = jadwal_pelatihan.id_pelatihan)'),
            ]);

        Schema::table('daftar_pelatihan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_instruktur');
        });
    }

    public function down(): void
    {
        Schema::table('daftar_pelatihan', function (Blueprint $table) {
            $table->foreignId('id_instruktur')
                ->nullable()
                ->after('id_admin')
                ->constrained('instruktur')
                ->nullOnDelete();
        });

        // Isi kembali dari instruktur jadwal terbaru tiap program.
        DB::table('daftar_pelatihan')->update([
            'id_instruktur' => DB::raw('(select jadwal_pelatihan.id_instruktur from jadwal_pelatihan where jadwal_pelatihan.id_pelatihan = daftar_pelatihan.id_pelatihan order by jadwal_pelatihan.created_at desc, jadwal_pelatihan.id_jadwal desc limit 1)'),
        ]);
    }
};
