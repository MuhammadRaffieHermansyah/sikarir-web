<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Absen;
use App\Models\Angkatan;
use App\Models\JadwalPelatihan;
use App\Models\Peserta;
use App\Models\SesiPresensi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Rekap kehadiran per peserta per jadwal, dipakai halaman Rekap Presensi dan detail program.
 */
trait RekapKehadiran
{
    /**
     * @return array{id_pelatihan: ?int, id_angkatan: ?int, id_jadwal: ?int, tanggal_mulai: ?string, tanggal_selesai: ?string, status: ?string}
     */
    protected function validateRekapFilters(Request $request): array
    {
        $validated = $request->validate([
            'id_pelatihan' => 'nullable|integer|exists:daftar_pelatihan,id_pelatihan',
            'id_angkatan' => 'nullable|integer|exists:angkatan,id_angkatan',
            'id_jadwal' => 'nullable|integer|exists:jadwal_pelatihan,id_jadwal',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'status' => 'nullable|in:hadir,izin,sakit,alpha',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        return $validated + [
            'id_pelatihan' => null,
            'id_angkatan' => null,
            'id_jadwal' => null,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
            'status' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildRekap(array $filters): array
    {
        $filters += ['id_pelatihan' => null, 'id_angkatan' => null, 'id_jadwal' => null, 'tanggal_mulai' => null, 'tanggal_selesai' => null, 'status' => null];
        $idJadwals = $this->idJadwalTerfilter($filters);

        $alpha = "('alpha', 'alpa')";
        $rows = $this->rekapQuery($filters, $idJadwals)
            ->selectRaw("id_peserta, id_jadwal, COUNT(*) AS total,
                SUM(CASE WHEN status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                SUM(CASE WHEN status_kehadiran = 'izin' THEN 1 ELSE 0 END) AS izin,
                SUM(CASE WHEN status_kehadiran = 'sakit' THEN 1 ELSE 0 END) AS sakit,
                SUM(CASE WHEN status_kehadiran IN {$alpha} THEN 1 ELSE 0 END) AS alpha")
            ->groupBy('id_peserta', 'id_jadwal')
            ->get()
            ->keyBy(fn ($row): string => $row->id_peserta.'-'.$row->id_jadwal);

        // Sesi yang sudah selesai tanpa catatan presensi dihitung alpha (tidak berlaku saat
        // memfilter status hadir/izin/sakit).
        $alphaOtomatis = collect();
        if (in_array($filters['status'], [null, 'alpha'], true)) {
            SesiPresensi::alphaTanpaCatatan($filters + ['id_jadwals' => $idJadwals])
                ->each(function ($perJadwal, $idPeserta) use ($alphaOtomatis): void {
                    foreach ($perJadwal as $idJadwal => $jumlah) {
                        $alphaOtomatis->put($idPeserta.'-'.$idJadwal, (int) $jumlah);
                    }
                });
        }

        $kunci = $rows->keys()->merge($alphaOtomatis->keys())->unique()->values();
        $pasangan = $kunci->map(fn (string $k): array => array_map('intval', explode('-', $k)));

        $pesertas = Peserta::with('user:id,email')
            ->whereIn('id_peserta', $pasangan->pluck(0)->unique())
            ->get()
            ->keyBy('id_peserta');

        $jadwals = JadwalPelatihan::with(['pelatihan:id_pelatihan,nama_pelatihan', 'angkatan:id_angkatan,nama'])
            ->whereIn('id_jadwal', $pasangan->pluck(1)->unique())
            ->get(['id_jadwal', 'id_pelatihan', 'id_angkatan', 'tanggal_mulai', 'tanggal_selesai'])
            ->keyBy('id_jadwal');

        $rekapPeserta = $pasangan->map(function (array $p) use ($rows, $pesertas, $jadwals, $alphaOtomatis) {
            [$idPeserta, $idJadwal] = $p;
            $row = $rows->get($idPeserta.'-'.$idJadwal);
            $tambahanAlpha = (int) $alphaOtomatis->get($idPeserta.'-'.$idJadwal, 0);
            $hadir = (int) ($row->hadir ?? 0);
            $total = (int) ($row->total ?? 0) + $tambahanAlpha;
            $persentase = $total > 0 ? round($hadir / $total * 100, 1) : 0;

            return (object) [
                'peserta' => $pesertas->get($idPeserta),
                'jadwal' => $jadwals->get($idJadwal),
                'hadir' => $hadir,
                'izin' => (int) ($row->izin ?? 0),
                'sakit' => (int) ($row->sakit ?? 0),
                'alpha' => (int) ($row->alpha ?? 0) + $tambahanAlpha,
                'total' => $total,
                'persentase' => $persentase,
                'status_lulus' => $persentase >= 80 ? 'Memenuhi Syarat' : 'Perlu Perhatian',
            ];
        })->sortBy([
            fn ($a, $b) => ($a->jadwal->angkatan->nama ?? '') <=> ($b->jadwal->angkatan->nama ?? ''),
            fn ($a, $b) => ($a->peserta->nomor_peserta ?? '') <=> ($b->peserta->nomor_peserta ?? ''),
        ])->values();

        $total = $rekapPeserta->sum('total');
        $totalHadir = $rekapPeserta->sum('hadir');

        return [
            'selectedJadwal' => $filters['id_jadwal']
                ? JadwalPelatihan::with(['pelatihan', 'angkatan', 'instruktur', 'ruanganWorkshop'])->find($filters['id_jadwal'])
                : null,
            'selectedAngkatan' => $filters['id_angkatan'] ? Angkatan::find($filters['id_angkatan']) : null,
            'rekapPeserta' => $rekapPeserta,
            'totalHadir' => $totalHadir,
            'totalIzin' => $rekapPeserta->sum('izin'),
            'totalSakit' => $rekapPeserta->sum('sakit'),
            'totalAlpha' => $rekapPeserta->sum('alpha'),
            'persenHadir' => $total > 0 ? round($totalHadir / $total * 100, 1) : 0,
        ];
    }

    /**
     * Jadwal yang cocok dengan filter program, angkatan, dan jadwal; null bila tidak ada filter itu.
     *
     * @param  array<string, mixed>  $filters
     * @return list<int>|null
     */
    private function idJadwalTerfilter(array $filters): ?array
    {
        if (! $filters['id_pelatihan'] && ! $filters['id_angkatan'] && ! $filters['id_jadwal']) {
            return null;
        }

        return JadwalPelatihan::query()
            ->when($filters['id_jadwal'], fn (Builder $q, $v) => $q->whereKey($v))
            ->when($filters['id_pelatihan'], fn (Builder $q, $v) => $q->where('id_pelatihan', $v))
            ->when($filters['id_angkatan'], fn (Builder $q, $v) => $q->where('id_angkatan', $v))
            ->pluck('id_jadwal')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>|null  $idJadwals
     */
    private function rekapQuery(array $filters, ?array $idJadwals): Builder
    {
        return Absen::query()
            ->when($idJadwals !== null, fn (Builder $q) => $q->whereIn('id_jadwal', $idJadwals))
            ->when($filters['tanggal_mulai'], fn (Builder $q, $v) => $q->where('tanggal', '>=', $v))
            ->when($filters['tanggal_selesai'], fn (Builder $q, $v) => $q->where('tanggal', '<=', $v))
            ->when($filters['status'], fn (Builder $q, $v) => $q->whereIn('status_kehadiran', $v === 'alpha' ? ['alpha', 'alpa'] : [$v]));
    }
}
