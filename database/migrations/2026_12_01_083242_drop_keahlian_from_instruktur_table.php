<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keahlian teks bebas dari mobile digantikan bidang keahlian 1–3 dari master.
     */
    public function up(): void
    {
        Schema::table('instruktur', function (Blueprint $table) {
            $table->dropColumn('keahlian');
        });
    }

    public function down(): void
    {
        Schema::table('instruktur', function (Blueprint $table) {
            $table->string('keahlian', 200)->nullable()->after('nomor_wa');
        });
    }
};
