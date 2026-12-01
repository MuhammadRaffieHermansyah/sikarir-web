<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sertifikats', function (Blueprint $table) {
            $table->id('id_sertifikat');
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->foreignId('id_peserta')->constrained('pesertas', 'id_peserta')->cascadeOnDelete();
            $table->string('no_sertifikat', 100)->unique();
            $table->date('tanggal_terbit');
            $table->string('file_sertifikat')->nullable();
            $table->foreignId('id_admin')->constrained('admin_blks', 'id_admin')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['id_jadwal', 'id_peserta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikats');
    }
};
