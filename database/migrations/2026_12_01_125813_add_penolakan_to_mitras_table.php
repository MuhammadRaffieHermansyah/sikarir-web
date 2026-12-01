<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status verifikasi mitra jadi tiga: pending, terverifikasi (is_verified), dan ditolak (ditolak_at + alasan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mitras', function (Blueprint $table) {
            $table->timestamp('ditolak_at')->nullable()->after('verified_by');
            $table->string('alasan_penolakan', 500)->nullable()->after('ditolak_at');
        });
    }

    public function down(): void
    {
        Schema::table('mitras', function (Blueprint $table) {
            $table->dropColumn(['ditolak_at', 'alasan_penolakan']);
        });
    }
};
