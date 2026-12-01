<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul', function (Blueprint $table) {
            $table->id('id_modul');
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('pertemuan_ke');
            $table->timestamps();
        });

        Schema::create('materi', function (Blueprint $table) {
            $table->id('id_materi');
            $table->foreignId('id_modul')->constrained('modul', 'id_modul')->cascadeOnDelete();
            $table->string('judul');
            $table->enum('tipe', ['file', 'link', 'teks']);
            $table->string('url', 2048)->nullable();
            $table->string('nama_file')->nullable();
            $table->longText('konten')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
        Schema::dropIfExists('modul');
    }
};
