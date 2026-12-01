<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_presensi', function (Blueprint $table) {
            $table->id('id_sesi');
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->unsignedBigInteger('id_instruktur')->nullable();
            $table->unsignedInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->decimal('lokasi_latitude', 10, 7)->nullable();
            $table->decimal('lokasi_longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meter')->default(100);
            $table->boolean('absen_dibuka')->default(false);
            $table->timestamps();

            $table->unique(['id_jadwal', 'pertemuan_ke']);
            $table->index(['id_jadwal', 'absen_dibuka', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_presensi');
    }
};
