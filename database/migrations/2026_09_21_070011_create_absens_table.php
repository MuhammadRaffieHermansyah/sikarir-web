<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absens', function (Blueprint $table) {
            $table->id('id_absen');
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->foreignId('id_sesi')->nullable()->constrained('sesi_presensi', 'id_sesi')->nullOnDelete();
            $table->foreignId('id_peserta')->constrained('pesertas', 'id_peserta')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->time('jam_hadir')->nullable();
            $table->string('status_kehadiran', 30)->default('hadir');
            $table->string('keterangan')->nullable();
            $table->string('lampiran')->nullable()->comment('Path lampiran izin/sakit (disk public)');
            $table->decimal('latitude', 10, 7)->nullable()->comment('Latitude GPS peserta saat presensi');
            $table->decimal('longitude', 10, 7)->nullable()->comment('Longitude GPS peserta saat presensi');
            $table->decimal('jarak_meter', 8, 2)->nullable()->comment('Jarak peserta ke lokasi pelatihan dalam meter');
            $table->timestamps();

            $table->unique(['id_jadwal', 'id_peserta', 'tanggal']);
            $table->unique(['id_peserta', 'id_sesi']);
            $table->index(['id_peserta', 'tanggal'], 'absens_peserta_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absens');
    }
};
