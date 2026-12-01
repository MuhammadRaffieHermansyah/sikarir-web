<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Titik presensi tidak lagi diatur per jadwal: sesi presensi menetapkan
     * koordinatnya sendiri, selain itu dipakai config('blk.presensi').
     */
    public function up(): void
    {
        Schema::table('jadwal_pelatihan', function (Blueprint $table) {
            $table->dropColumn(['lokasi_latitude', 'lokasi_longitude', 'radius_meter']);
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pelatihan', function (Blueprint $table) {
            $table->decimal('lokasi_latitude', 10, 7)->nullable()->comment('Latitude lokasi pelatihan (titik pusat absensi)');
            $table->decimal('lokasi_longitude', 10, 7)->nullable()->comment('Longitude lokasi pelatihan (titik pusat absensi)');
            $table->unsignedInteger('radius_meter')->default(100)->comment('Radius (dalam meter) yang diizinkan untuk presensi');
        });
    }
};
