<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_hari_libur', function (Blueprint $table) {
            $table->foreignId('id_jadwal')->constrained('jadwal_pelatihan', 'id_jadwal')->cascadeOnDelete();
            $table->foreignId('id_hari_libur')->constrained('hari_libur')->cascadeOnDelete();
            $table->primary(['id_jadwal', 'id_hari_libur']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_hari_libur');
    }
};
