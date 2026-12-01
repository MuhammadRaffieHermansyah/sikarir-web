<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sertifikat extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_sertifikat';

    protected $fillable = ['id_jadwal', 'id_peserta', 'no_sertifikat', 'tanggal_terbit', 'file_sertifikat'];

    protected $casts = ['tanggal_terbit' => 'date'];

    public function getIdAttribute()
    {
        return $this->getKey();
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalPelatihan::class, 'id_jadwal');
    }

    public function peserta()
    {
        return $this->belongsTo(Peserta::class, 'id_peserta');
    }
}
