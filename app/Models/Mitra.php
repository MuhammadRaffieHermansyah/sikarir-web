<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Mitra extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_mitra';

    protected $fillable = [
        'id_user', 'nama', 'nama_perusahaan', 'jenis_mitra', 'logo_perusahaan', 'provinsi', 'kota', 'alamat', 'no_telp',
        'no_izin', 'surat_legalitas_path', 'surat_permohonan_kerjasama_path', 'is_verified', 'verified_at',
        'verified_by', 'jabatan_pic', 'bidang_usaha',
    ];

    /**
     * Keep the internal `nama` column out of the mobile API payload.
     *
     * @var list<string>
     */
    protected $hidden = ['nama'];

    /**
     * Kolom profil yang diisi mitra sendiri setelah akun diverifikasi admin,
     * beserta labelnya untuk ditampilkan.
     *
     * @var array<string, string>
     */
    public const KOLOM_PROFIL_LANJUTAN = [
        'jenis_mitra' => 'Jenis Kemitraan',
        'bidang_usaha' => 'Bidang Usaha',
        'jabatan_pic' => 'Jabatan PIC',
        'no_telp' => 'Nomor Telepon',
        'no_izin' => 'Nomor Izin Usaha / NIB',
        'provinsi' => 'Provinsi',
        'kota' => 'Kota / Kabupaten',
        'alamat' => 'Alamat Lengkap',
        'logo_perusahaan' => 'Logo Perusahaan',
    ];

    /**
     * Label kolom profil lanjutan yang masih kosong.
     *
     * @return array<string, string>
     */
    public function kolomProfilKosong(): array
    {
        return array_filter(
            self::KOLOM_PROFIL_LANJUTAN,
            fn (string $label, string $kolom): bool => blank($this->getAttribute($kolom)),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    public function profilLengkap(): bool
    {
        return $this->kolomProfilKosong() === [];
    }

    protected function casts(): array
    {
        return ['is_verified' => 'boolean', 'verified_at' => 'datetime'];
    }

    public function getIdAttribute()
    {
        return $this->getKey();
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_perusahaan ? Storage::url($this->logo_perusahaan) : null;
    }

    public function getTeleponAttribute()
    {
        return $this->attributes['no_telp'] ?? null;
    }

    public function setTeleponAttribute($value)
    {
        $this->attributes['no_telp'] = $value;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function lowongan()
    {
        return $this->hasMany(DaftarLowongan::class, 'id_mitra');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
