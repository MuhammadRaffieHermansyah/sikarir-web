<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class JadwalPelatihan extends Model
{
    use HasFactory;

    /** Kolom yang menentukan bentrok ruangan atau instruktur. */
    private const KOLOM_BENTROK = [
        'id_pelatihan', 'tanggal_mulai', 'tanggal_selesai', 'jam_mulai', 'jam_selesai',
        'id_ruangan_workshop', 'id_instruktur', 'status',
    ];

    protected $table = 'jadwal_pelatihan';

    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_pelatihan', 'id_angkatan', 'tanggal_mulai', 'tanggal_selesai',
        'jam_mulai', 'jam_selesai', 'id_instruktur',
        'id_ruangan_workshop', 'status',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    /**
     * Titik presensi tidak lagi disimpan per jadwal. Nilainya diambil dari
     * config('blk.presensi') dan tetap dikirim di API karena dibaca aplikasi mobile.
     *
     * @var list<string>
     */
    protected $appends = ['lokasi_latitude', 'lokasi_longitude', 'radius_meter'];

    protected function lokasiLatitude(): Attribute
    {
        return Attribute::get(fn (): float => (float) config('blk.presensi.latitude'));
    }

    protected function lokasiLongitude(): Attribute
    {
        return Attribute::get(fn (): float => (float) config('blk.presensi.longitude'));
    }

    protected function radiusMeter(): Attribute
    {
        return Attribute::get(fn (): int => (int) config('blk.presensi.radius_meter'));
    }

    protected static function booted(): void
    {
        static::saved(function (self $jadwal): void {
            if ($jadwal->wasRecentlyCreated || $jadwal->wasChanged(['tanggal_mulai', 'tanggal_selesai'])) {
                $jadwal->sinkronHariLibur();
            }
        });
    }

    public function getIdAttribute()
    {
        return $this->getKey();
    }

    /**
     * Hari libur nasional yang jatuh di dalam periode jadwal (lewat tabel pivot jadwal_hari_libur).
     */
    public function hariLibur(): BelongsToMany
    {
        return $this->belongsToMany(HariLibur::class, 'jadwal_hari_libur', 'id_jadwal', 'id_hari_libur')
            ->orderBy('tanggal');
    }

    /**
     * Cocokkan isi pivot dengan hari libur di antara tanggal mulai dan tanggal selesai.
     */
    public function sinkronHariLibur(): void
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            $this->hariLibur()->sync([]);

            return;
        }

        $this->hariLibur()->sync(
            HariLibur::whereBetween('tanggal', [$this->tanggal_mulai->toDateString(), $this->tanggal_selesai->toDateString()])
                ->pluck('id')
                ->all()
        );
    }

    public function pelatihan()
    {
        return $this->belongsTo(DaftarPelatihan::class, 'id_pelatihan');
    }

    public function angkatan()
    {
        return $this->belongsTo(Angkatan::class, 'id_angkatan');
    }

    public function instruktur()
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur');
    }

    public function ruanganWorkshop()
    {
        return $this->belongsTo(RuanganWorkshop::class, 'id_ruangan_workshop');
    }

    public function kelas()
    {
        return $this->hasMany(KelasPelatihan::class, 'id_jadwal');
    }

    public function absensi()
    {
        return $this->hasMany(Absen::class, 'id_jadwal');
    }

    public function sertifikat()
    {
        return $this->hasMany(Sertifikat::class, 'id_jadwal');
    }

    public function modul()
    {
        return $this->hasMany(Modul::class, 'id_jadwal');
    }

    public function diampuOleh(User $user): bool
    {
        return $user->role === 'instruktur'
            && $this->id_instruktur !== null
            && Instruktur::where('id', $this->id_instruktur)->where('id_user', $user->id)->exists();
    }

    /**
     * Tolak jadwal yang memakai ruangan atau instruktur yang sama dengan jadwal lain
     * pada rentang tanggal dan jam yang beririsan. Program pelatihan yang sama juga
     * tidak boleh punya dua jadwal dengan rentang tanggal beririsan (berapa pun jamnya):
     * jadwal baru baru bisa dimulai setelah jadwal sebelumnya berakhir.
     * Jadwal berstatus selesai diabaikan. Jam kosong dianggap sepanjang hari.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public static function pastikanTidakBentrok(array $data, ?self $kecuali = null): void
    {
        $data = [...($kecuali?->only(self::KOLOM_BENTROK) ?? []), ...$data];

        if (($data['status'] ?? null) === 'selesai') {
            return;
        }

        $periksa = [
            'id_ruangan_workshop' => 'Ruangan workshop',
            'id_instruktur' => 'Instruktur',
        ];

        $pesan = [];

        if (! empty($data['id_pelatihan'])) {
            $programSama = static::query()
                ->with('pelatihan:id_pelatihan,nama_pelatihan')
                ->where('id_pelatihan', $data['id_pelatihan'])
                ->where('status', '!=', 'selesai')
                ->when($kecuali, fn (Builder $query) => $query->whereKeyNot($kecuali->getKey()))
                ->beririsanDengan(
                    Carbon::parse($data['tanggal_mulai'])->toDateString(),
                    Carbon::parse($data['tanggal_selesai'])->toDateString(),
                    null,
                    null,
                )
                ->orderBy('tanggal_mulai')
                ->first();

            if ($programSama !== null) {
                $pesan['id_pelatihan'] = sprintf(
                    'Program "%s" masih punya jadwal yang belum berakhir (%s – %s). Jadwal baru untuk program ini baru bisa dimulai setelah %s.',
                    $programSama->pelatihan?->nama_pelatihan ?? 'ini',
                    $programSama->tanggal_mulai->translatedFormat('d M Y'),
                    $programSama->tanggal_selesai->translatedFormat('d M Y'),
                    $programSama->tanggal_selesai->translatedFormat('d M Y'),
                );
            }
        }

        foreach ($periksa as $kolom => $label) {
            if (empty($data[$kolom])) {
                continue;
            }

            $bentrok = static::query()
                ->with('pelatihan:id_pelatihan,nama_pelatihan')
                ->where($kolom, $data[$kolom])
                ->where('status', '!=', 'selesai')
                ->when($kecuali, fn (Builder $query) => $query->whereKeyNot($kecuali->getKey()))
                ->beririsanDengan(
                    Carbon::parse($data['tanggal_mulai'])->toDateString(),
                    Carbon::parse($data['tanggal_selesai'])->toDateString(),
                    self::normalkanJam($data['jam_mulai'] ?? null),
                    self::normalkanJam($data['jam_selesai'] ?? null),
                )
                ->orderBy('tanggal_mulai')
                ->first();

            if ($bentrok !== null) {
                $pesan[$kolom] = sprintf(
                    '%s sudah dipakai jadwal "%s" pada %s – %s%s. Pilih %s lain atau ubah tanggal/jam.',
                    $label,
                    $bentrok->pelatihan?->nama_pelatihan ?? 'lain',
                    $bentrok->tanggal_mulai->translatedFormat('d M Y'),
                    $bentrok->tanggal_selesai->translatedFormat('d M Y'),
                    $bentrok->jam_mulai && $bentrok->jam_selesai
                        ? ', jam '.substr($bentrok->jam_mulai, 0, 5).'–'.substr($bentrok->jam_selesai, 0, 5)
                        : '',
                    strtolower($label),
                );
            }
        }

        if ($pesan !== []) {
            throw ValidationException::withMessages($pesan);
        }
    }

    /**
     * Jadwal yang rentang tanggal dan jamnya beririsan dengan rentang yang diberikan.
     */
    public function scopeBeririsanDengan(Builder $query, string $tanggalMulai, string $tanggalSelesai, ?string $jamMulai, ?string $jamSelesai): void
    {
        $query->whereDate('tanggal_mulai', '<=', $tanggalSelesai)
            ->whereDate('tanggal_selesai', '>=', $tanggalMulai)
            ->when($jamMulai !== null && $jamSelesai !== null, function (Builder $query) use ($jamMulai, $jamSelesai) {
                $query->where(function (Builder $jam) use ($jamMulai, $jamSelesai) {
                    $jam->whereNull('jam_mulai')
                        ->orWhereNull('jam_selesai')
                        ->orWhere(fn (Builder $irisan) => $irisan
                            ->where('jam_mulai', '<', $jamSelesai)
                            ->where('jam_selesai', '>', $jamMulai));
                });
            });
    }

    protected static function normalkanJam(?string $jam): ?string
    {
        return $jam === null || $jam === '' ? null : Carbon::parse($jam)->format('H:i:s');
    }

    public function diikutiOleh(User $user): bool
    {
        $idPeserta = $user->peserta?->id_peserta;

        return $idPeserta !== null && $this->kelas()->where('id_peserta', $idPeserta)->exists();
    }
}
