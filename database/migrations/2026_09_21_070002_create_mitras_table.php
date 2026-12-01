<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitras', function (Blueprint $table) {
            $table->id('id_mitra');
            $table->foreignId('id_user')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama', 150)->nullable();
            $table->string('nama_perusahaan', 150)->index();
            $table->string('jenis_mitra', 100)->nullable()->index();
            $table->string('logo_perusahaan')->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kota', 100)->nullable();
            $table->text('alamat')->nullable();
            $table->string('no_telp', 20)->nullable();
            $table->string('no_izin', 100)->nullable();
            $table->string('jabatan_pic', 100)->nullable();
            $table->string('bidang_usaha', 150)->nullable();
            $table->string('surat_legalitas_path')->nullable();
            $table->string('surat_permohonan_kerjasama_path')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditolak_at')->nullable();
            $table->string('alasan_penolakan', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitras');
    }
};
