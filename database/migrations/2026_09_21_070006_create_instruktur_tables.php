<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruktur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('nomor_wa', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('bidang_keahlian', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->timestamps();
        });

        Schema::create('instruktur_bidang_keahlian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_instruktur')->constrained('instruktur')->cascadeOnDelete();
            $table->foreignId('id_bidang_keahlian')->constrained('bidang_keahlian')->restrictOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();

            $table->unique(['id_instruktur', 'id_bidang_keahlian'], 'instruktur_bidang_unik');
            $table->unique(['id_instruktur', 'urutan'], 'instruktur_bidang_urutan_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instruktur_bidang_keahlian');
        Schema::dropIfExists('bidang_keahlian');
        Schema::dropIfExists('instruktur');
    }
};
