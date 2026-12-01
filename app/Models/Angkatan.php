<?php

namespace App\Models;

use Database\Factories\AngkatanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Angkatan extends Model
{
    /** @use HasFactory<AngkatanFactory> */
    use HasFactory;

    protected $table = 'angkatan';

    protected $primaryKey = 'id_angkatan';

    protected $fillable = ['nama', 'tahun'];

    protected $casts = ['tahun' => 'integer'];

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPelatihan::class, 'id_angkatan');
    }

    /**
     * Kelas (peserta terdaftar) pada angkatan ini, lewat jadwalnya.
     */
    public function kelas(): HasManyThrough
    {
        return $this->hasManyThrough(KelasPelatihan::class, JadwalPelatihan::class, 'id_angkatan', 'id_jadwal', 'id_angkatan', 'id_jadwal');
    }
}
