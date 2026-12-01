<?php

namespace App\Models;

use App\Models\Concerns\HasImageThumbnail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DaftarPelatihan extends Model
{
    use HasFactory, HasImageThumbnail;

    protected $table = 'daftar_pelatihan';

    protected $primaryKey = 'id_pelatihan';

    protected $fillable = ['id_admin', 'nama_pelatihan', 'deskripsi_pelatihan', 'gambar', 'id_durasi', 'kuota'];

    protected $casts = ['kuota' => 'integer'];

    public function getIdAttribute()
    {
        return $this->getKey();
    }

    public function admin()
    {
        return $this->belongsTo(AdminBlk::class, 'id_admin');
    }

    /**
     * Jadwal yang paling baru dibuat. Urutannya sama dengan hitungan kuota terisi di API.
     */
    public function jadwalTerbaru(): HasOne
    {
        return $this->hasOne(JadwalPelatihan::class, 'id_pelatihan')->ofMany([
            'created_at' => 'max',
            'id_jadwal' => 'max',
        ]);
    }

    public function durasi(): BelongsTo
    {
        return $this->belongsTo(DurasiPelatihan::class, 'id_durasi');
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalPelatihan::class, 'id_pelatihan');
    }

    public function getDurasiLabelAttribute(): ?string
    {
        return $this->durasi?->durasi_label;
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('storage/'.$this->gambar) : null;
    }

    public function getJadwalTerdekatAttribute()
    {
        return $this->jadwal
            ->where('status', 'tersedia')
            ->filter(fn ($j) => $j->tanggal_mulai->gte(now()->startOfDay()))
            ->sortBy('tanggal_mulai')
            ->first();
    }
}
