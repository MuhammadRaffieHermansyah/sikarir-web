<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'verified_by', 'ditolak_at', 'alasan_penolakan', 'jabatan_pic', 'bidang_usaha',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * Label status verifikasi untuk tampilan.
     *
     * @var array<string, string>
     */
    public const STATUS_LABEL = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_TERVERIFIKASI => 'Terverifikasi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    /**
     * Keep the internal `nama` column out of the mobile API payload.
     *
     * @var list<string>
     */
    protected $hidden = ['nama', 'ditolak_at', 'alasan_penolakan'];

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
        return ['is_verified' => 'boolean', 'verified_at' => 'datetime', 'ditolak_at' => 'datetime'];
    }

    public function statusVerifikasi(): string
    {
        return match (true) {
            $this->is_verified => self::STATUS_TERVERIFIKASI,
            $this->ditolak_at !== null => self::STATUS_DITOLAK,
            default => self::STATUS_PENDING,
        };
    }

    public function statusVerifikasiLabel(): string
    {
        return self::STATUS_LABEL[$this->statusVerifikasi()];
    }

    /**
     * Filter mitra menurut status verifikasi.
     */
    public function scopeDenganStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            self::STATUS_TERVERIFIKASI => $query->where('is_verified', true),
            self::STATUS_DITOLAK => $query->where('is_verified', false)->whereNotNull('ditolak_at'),
            default => $query->where('is_verified', false)->whereNull('ditolak_at'),
        };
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
