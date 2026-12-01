<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_lowongan', function (Blueprint $table) {
            $table->id('id_lowongan');
            $table->foreignId('id_mitra')->constrained('mitras', 'id_mitra')->cascadeOnDelete();
            $table->string('judul_lowongan', 100);
            $table->string('lokasi', 150);
            $table->text('deskripsi');
            $table->text('kualifikasi');
            $table->string('gambar')->nullable();
            $table->date('tanggal_posting');
            $table->enum('status', ['aktif', 'draft', 'ditutup'])->default('aktif')->index();
            $table->timestamps();

            $table->index(['status', 'id_lowongan'], 'daftar_lowongan_status_id_index');
        });

        Schema::create('lamaran_lowongan', function (Blueprint $table) {
            $table->id('id_lamaran');
            $table->foreignId('id_lowongan')->constrained('daftar_lowongan', 'id_lowongan')->cascadeOnDelete();
            $table->foreignId('id_peserta')->constrained('pesertas', 'id_peserta')->cascadeOnDelete();
            $table->date('tanggal_melamar');
            $table->enum('status', ['melamar', 'diproses', 'wawancara', 'diterima', 'ditolak'])->default('melamar');
            $table->text('catatan_pelamar')->nullable();
            $table->string('resume_url')->nullable();
            $table->timestamps();
            $table->unique(['id_lowongan', 'id_peserta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lamaran_lowongan');
        Schema::dropIfExists('daftar_lowongan');
    }
};
