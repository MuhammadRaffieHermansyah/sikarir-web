<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_blks', function (Blueprint $table) {
            $table->id('id_admin');
            $table->foreignId('id_user')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_blks');
    }
};
