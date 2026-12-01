<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = ['tanggal', 'keterangan', 'sumber'];

    protected $casts = ['tanggal' => 'date'];

    /**
     * Jadwal pelatihan yang periodenya melewati hari libur ini.
     */
    public function jadwal(): BelongsToMany
    {
        return $this->belongsToMany(JadwalPelatihan::class, 'jadwal_hari_libur', 'id_hari_libur', 'id_jadwal');
    }
}
