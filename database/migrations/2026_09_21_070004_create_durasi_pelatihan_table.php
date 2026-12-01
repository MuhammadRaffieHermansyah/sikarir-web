<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('durasi_pelatihan', function (Blueprint $table) {
            $table->id('id_durasi');
            $table->integer('hari');
            $table->integer('jam');
            $table->timestamps();
            $table->unique(['hari', 'jam']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('durasi_pelatihan');
    }
};
