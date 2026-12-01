<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_pelatihan', function (Blueprint $table) {
            $table->id('id_kelas');
            $table->foreignId('id_peserta')->constrained('pesertas', 'id_peserta')->cascadeOnDelete();
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->string('status', 30)->default('terdaftar');
            $table->timestamps();
            $table->unique(['id_peserta', 'id_jadwal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_pelatihan');
    }
};
