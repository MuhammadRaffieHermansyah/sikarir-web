<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_pelatihan', function (Blueprint $table) {
            $table->id('id_pelatihan');
            $table->foreignId('id_admin')->nullable()->constrained('admin_blks', 'id_admin')->nullOnDelete();
            $table->foreignId('id_durasi')->nullable()->constrained('durasi_pelatihan', 'id_durasi')->nullOnDelete();
            $table->string('nama_pelatihan', 100)->index('daftar_pelatihan_nama_index');
            $table->text('deskripsi_pelatihan')->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedInteger('kuota')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_pelatihan');
    }
};
