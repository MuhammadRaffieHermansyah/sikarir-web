<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ExportsXlsx;
use App\Http\Controllers\Concerns\RekapKehadiran;
use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\JadwalPelatihan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Rekap presensi untuk admin BLK. Log presensi harian tidak dikelola di web;
 * presensi dicatat peserta dan instruktur lewat aplikasi mobile.
 */
class AbsenController extends Controller
{
    use ExportsXlsx;
    use RekapKehadiran;

    /**
     * Halaman rekapitulasi kehadiran (khusus admin BLK).
     */
    public function rekap(Request $request): View
    {
        $rekap = $this->buildRekap($this->validateRekapFilters($request));

        $pelatihans = DaftarPelatihan::orderBy('nama_pelatihan')->get(['id_pelatihan', 'nama_pelatihan']);
        $angkatans = Angkatan::orderByDesc('tahun')->orderBy('nama')->get(['id_angkatan', 'nama']);
        $jadwals = JadwalPelatihan::with(['pelatihan:id_pelatihan,nama_pelatihan', 'angkatan:id_angkatan,nama'])
            ->orderByDesc('id_jadwal')
            ->get();

        return view('absen.rekap', $rekap + compact('pelatihans', 'angkatans', 'jadwals'));
    }

    /**
     * Ekspor rekapitulasi kehadiran per peserta ke file Excel (.xlsx) berformat tabel.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->validateRekapFilters($request);
        $rekap = $this->buildRekap($filters);

        $keterangan = collect([
            $rekap['selectedJadwal'] ? 'Jadwal: '.($rekap['selectedJadwal']->pelatihan->nama_pelatihan ?? '-') : null,
            $filters['id_pelatihan'] && ! $rekap['selectedJadwal'] ? 'Program: '.(DaftarPelatihan::find($filters['id_pelatihan'])->nama_pelatihan ?? '-') : null,
            $rekap['selectedAngkatan'] ? 'Angkatan: '.$rekap['selectedAngkatan']->nama : null,
        ])->filter()->implode(' | ');

        return $this->xlsx('rekap-absensi', 'Rekapitulasi Kehadiran Peserta', [
            'No', 'No. Peserta', 'Nama Peserta', 'Email', 'Program', 'Angkatan', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Total Sesi', 'Persentase Hadir (%)', 'Status Kelayakan',
        ], $rekap['rekapPeserta']->map(fn ($rp, int $i): array => [
            $i + 1,
            $rp->peserta->nomor_peserta ?? '-',
            $rp->peserta->nama ?? '-',
            $rp->peserta->user->email ?? '-',
            $rp->jadwal->pelatihan->nama_pelatihan ?? '-',
            $rp->jadwal->angkatan->nama ?? '-',
            $rp->hadir,
            $rp->izin,
            $rp->sakit,
            $rp->alpha,
            $rp->total,
            $rp->persentase,
            $rp->status_lulus,
        ])->all(), $keterangan ?: null);
    }

    /**
     * Halaman cetak laporan resmi (print / simpan PDF dari browser).
     */
    public function cetak(Request $request): View
    {
        $filters = $this->validateRekapFilters($request);
        $selectedPelatihan = $filters['id_pelatihan'] ? DaftarPelatihan::find($filters['id_pelatihan']) : null;

        return view('absen.cetak', $this->buildRekap($filters) + compact('selectedPelatihan'));
    }
}
