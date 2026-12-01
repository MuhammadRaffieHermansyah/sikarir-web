<?php

namespace App\Models;

use Database\Factories\BidangKeahlianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BidangKeahlian extends Model
{
    /** @use HasFactory<BidangKeahlianFactory> */
    use HasFactory;

    protected $table = 'bidang_keahlian';

    protected $fillable = [
        'nama',
    ];

    /**
     * Instruktur yang memiliki bidang keahlian ini (sebagai bidang 1, 2, atau 3).
     */
    public function instruktur(): BelongsToMany
    {
        return $this->belongsToMany(Instruktur::class, 'instruktur_bidang_keahlian', 'id_bidang_keahlian', 'id_instruktur')
            ->withPivot('urutan')
            ->withTimestamps();
    }
}
