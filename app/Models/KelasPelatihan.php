<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KelasPelatihan extends Model
{
    use HasFactory;

    protected $table = 'kelas_pelatihan';

    protected $primaryKey = 'id_kelas';

    protected $fillable = ['id_peserta', 'id_jadwal', 'status'];

    public function getIdAttribute()
    {
        return $this->getKey();
    }

    public function peserta()
    {
        return $this->belongsTo(Peserta::class, 'id_peserta');
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalPelatihan::class, 'id_jadwal');
    }

    /**
     * Status kelas yang berarti peserta masih menjalani pelatihan.
     *
     * @var list<string>
     */
    public const STATUS_BERJALAN = ['terdaftar', 'aktif'];

    /**
     * Kelas lain yang masih dijalani peserta: status terdaftar/aktif pada jadwal yang belum selesai.
     * Peserta hanya boleh mengikuti satu pelatihan pada satu waktu.
     */
    public static function berjalanMilik(int $idPeserta, ?int $kecualiIdKelas = null): ?self
    {
        return static::query()
            ->with('jadwal.pelatihan:id_pelatihan,nama_pelatihan')
            ->where('id_peserta', $idPeserta)
            ->whereIn('status', self::STATUS_BERJALAN)
            ->whereHas('jadwal', fn ($jadwal) => $jadwal->where('status', '!=', 'selesai'))
            ->when($kecualiIdKelas, fn ($query) => $query->whereKeyNot($kecualiIdKelas))
            ->first();
    }

    /**
     * Pesan penolakan bila peserta masih menjalani pelatihan lain, atau null bila boleh mendaftar.
     */
    public static function pesanSedangBerjalan(int $idPeserta, ?int $kecualiIdKelas = null): ?string
    {
        $berjalan = static::berjalanMilik($idPeserta, $kecualiIdKelas);

        if ($berjalan === null) {
            return null;
        }

        return sprintf(
            'Peserta masih mengikuti pelatihan "%s". Pendaftaran pelatihan baru bisa dilakukan setelah pelatihan tersebut selesai.',
            $berjalan->jadwal?->pelatihan?->nama_pelatihan ?? 'lain',
        );
    }
}
