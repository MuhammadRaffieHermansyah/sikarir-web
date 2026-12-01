<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesertas', function (Blueprint $table) {
            $table->id('id_peserta');
            $table->foreignId('id_user')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_admin')->nullable()->constrained('admin_blks', 'id_admin')->nullOnDelete();
            $table->string('nama', 150)->nullable();
            $table->string('nomor_peserta', 30)->unique();
            $table->string('jenis_kelamin', 20);
            $table->string('nomor_kk', 30)->nullable();
            $table->string('nomor_wa', 30)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->string('pendidikan_terakhir', 100)->nullable();
            $table->string('pendidikan_sekarang', 100)->nullable();
            $table->string('pas_foto')->nullable();
            $table->string('jurusan', 150)->nullable()->index();
            $table->boolean('is_disabilitas')->default(false);
            $table->string('jenis_disabilitas', 100)->nullable();
            $table->enum('status_pendidikan', ['sudah_lulus', 'masih_menempuh'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesertas');
    }
};
