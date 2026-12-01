<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pelatihan', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->foreignId('id_pelatihan')->constrained('daftar_pelatihan', 'id_pelatihan')->cascadeOnDelete();
            $table->foreignId('id_instruktur')->nullable()->constrained('instruktur')->nullOnDelete();
            $table->foreignId('id_ruangan_workshop')->nullable()->constrained('ruangan_workshop')->nullOnDelete();
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('status', 30)->default('tersedia')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelatihan');
    }
};
