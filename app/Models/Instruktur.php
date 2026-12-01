<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Instruktur extends Model
{
    use HasFactory;

    /** Jumlah maksimal bidang keahlian per instruktur (bidang 1 wajib, 2 dan 3 opsional). */
    public const MAKS_BIDANG = 3;

    protected $table = 'instruktur';

    protected $fillable = [
        'id_user',
        'nama',
        'nomor_wa',
        'keahlian',
    ];

    public function jadwal()
    {
        return $this->hasMany(JadwalPelatihan::class, 'id_instruktur');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Bidang keahlian instruktur, urut dari bidang utama.
     */
    public function bidangKeahlian(): BelongsToMany
    {
        return $this->belongsToMany(BidangKeahlian::class, 'instruktur_bidang_keahlian', 'id_instruktur', 'id_bidang_keahlian')
            ->withPivot('urutan')
            ->withTimestamps()
            ->orderByPivot('urutan');
    }

    /**
     * Simpan bidang keahlian sesuai urutan pilihan (indeks 0 = bidang 1).
     *
     * @param  array<int, int|string|null>  $idBidang
     */
    public function simpanBidangKeahlian(array $idBidang): void
    {
        $this->bidangKeahlian()->sync(
            collect($idBidang)
                ->filter()
                ->values()
                ->mapWithKeys(fn (int|string $id, int $indeks): array => [(int) $id => ['urutan' => $indeks + 1]])
                ->all()
        );
    }

    /**
     * Nama bidang keahlian dipisah koma, untuk ditampilkan di daftar dan pilihan.
     */
    protected function bidangKeahlianLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->bidangKeahlian->pluck('nama')->join(', ') ?: 'Bidang belum diisi');
    }
}
