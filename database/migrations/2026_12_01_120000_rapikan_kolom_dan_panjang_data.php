<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buang kolom yang tidak dipakai lagi dan samakan panjang kolom teks dengan batas validasinya.
 *
 * - absens: kolom presensi pulang (fitur pulang sudah dihapus dari mobile dan API).
 * - lamaran_lowongan.catatan_mitra: web tidak memproses lamaran, jadi catatan mitra tidak pernah diisi.
 * - Panjang varchar diperkecil dari 255 ke batas yang dipakai validasi web dan API.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{0: int, 1: int, 2: bool}>> tabel => kolom => [panjang baru, panjang lama, nullable]
     */
    private const PANJANG = [
        'admin_blks' => [
            'nama' => [150, 255, true],
        ],
        'mitras' => [
            'nama' => [150, 255, true],
            'nama_perusahaan' => [150, 255, false],
            'jenis_mitra' => [100, 255, true],
            'provinsi' => [100, 255, true],
            'kota' => [100, 255, true],
            'no_telp' => [20, 30, true],
            'no_izin' => [100, 255, true],
            'jabatan_pic' => [100, 255, true],
            'bidang_usaha' => [150, 255, true],
        ],
        'pesertas' => [
            'nama' => [150, 255, true],
            'nomor_peserta' => [30, 255, false],
            'nomor_kk' => [30, 255, true],
            'tempat_lahir' => [100, 255, true],
            'pendidikan_terakhir' => [100, 255, true],
            'pendidikan_sekarang' => [100, 255, true],
            'jurusan' => [150, 255, true],
        ],
        'instruktur' => [
            'nama' => [150, 255, false],
        ],
        'daftar_pelatihan' => [
            'nama_pelatihan' => [100, 255, false],
        ],
        'sertifikats' => [
            'no_sertifikat' => [100, 255, false],
        ],
        'ruangan_workshop' => [
            'nama_ruangan' => [150, 255, false],
        ],
    ];

    public function up(): void
    {
        Schema::table('absens', function (Blueprint $table) {
            $table->dropColumn(['jam_keluar', 'latitude_keluar', 'longitude_keluar', 'jarak_keluar_meter']);
        });

        Schema::table('lamaran_lowongan', function (Blueprint $table) {
            $table->dropColumn('catatan_mitra');
        });

        $this->ubahPanjang(0);
    }

    public function down(): void
    {
        $this->ubahPanjang(1);

        Schema::table('lamaran_lowongan', function (Blueprint $table) {
            $table->text('catatan_mitra')->nullable()->after('catatan_pelamar');
        });

        Schema::table('absens', function (Blueprint $table) {
            $table->time('jam_keluar')->nullable()->after('jam_hadir');
            $table->decimal('latitude_keluar', 10, 7)->nullable();
            $table->decimal('longitude_keluar', 10, 7)->nullable();
            $table->decimal('jarak_keluar_meter', 8, 2)->nullable();
        });
    }

    /**
     * Index (unique dan biasa) pada kolom tetap dipertahankan oleh change().
     */
    private function ubahPanjang(int $indeksPanjang): void
    {
        foreach (self::PANJANG as $tabel => $kolom) {
            Schema::table($tabel, function (Blueprint $table) use ($kolom, $indeksPanjang) {
                foreach ($kolom as $nama => $aturan) {
                    $table->string($nama, $aturan[$indeksPanjang])->nullable($aturan[2])->change();
                }
            });
        }
    }
};
