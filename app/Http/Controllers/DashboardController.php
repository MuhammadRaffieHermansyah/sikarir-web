<?php

namespace App\Http\Controllers;

use App\Models\DaftarLowongan;
use App\Models\DaftarPelatihan;
use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\KelasPelatihan;
use App\Models\LamaranLowongan;
use App\Models\Mitra;
use App\Models\Peserta;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'mitra') {
            $stats = [];

            if ($user->role === 'admin_blk') {
                $stats = Cache::remember('dashboard-stat-cards', 300, function (): array {
                    return [
                        'peserta' => Peserta::count(),
                        'instruktur' => Instruktur::count(),
                        'mitra' => Mitra::count(),
                        'pelatihan' => DaftarPelatihan::count(),
                        'sertifikat' => Sertifikat::count(),
                    ];
                });

                // Angka yang perlu ditindaklanjuti admin tidak di-cache agar langsung berubah setelah aksi.
                $stats += [
                    'mitra_menunggu' => Mitra::denganStatus(Mitra::STATUS_PENDING)->count(),
                    'pelatihan_berjalan' => JadwalPelatihan::where('status', 'berlangsung')->count(),
                    'lamaran_masuk' => LamaranLowongan::count(),
                    'lamaran_minggu_ini' => LamaranLowongan::where('created_at', '>=', now()->subDays(7))->count(),
                ];

                $perluTindakan = $this->perluTindakan();
            }

            return view('dashboard', [
                'stats' => $stats,
                'perluTindakan' => $perluTindakan ?? [],
            ]);
        }

        $mitra = $user->load('mitra')->mitra;

        if (! $mitra || ! $mitra->is_verified) {
            return view('dashboard.mitra', [
                'mitra' => $mitra,
                'isVerified' => false,
                'statistics' => null,
                'lowongans' => collect(),
            ]);
        }

        $lowonganQuery = DaftarLowongan::query()->where('id_mitra', $mitra->id_mitra);

        $statusCounts = (clone $lowonganQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statistics = [
            'aktif' => (int) ($statusCounts['aktif'] ?? 0),
            'draft' => (int) ($statusCounts['draft'] ?? 0),
            'ditutup' => (int) ($statusCounts['ditutup'] ?? 0),
            'pelamar' => LamaranLowongan::query()
                ->whereIn('id_lowongan', DaftarLowongan::select('id_lowongan')->where('id_mitra', $mitra->id_mitra))
                ->count(),
        ];

        $lowongans = $lowonganQuery
            ->withCount('lamaran')
            ->latest('id_lowongan')
            ->take(5)
            ->get();

        return view('dashboard.mitra', compact('mitra', 'statistics', 'lowongans') + [
            'isVerified' => true,
            'kolomKosong' => $mitra->kolomProfilKosong(),
        ]);
    }

    /**
     * Hal yang menunggu tindakan admin, dikelompokkan per titik alur.
     * Tiap kelompok berisi jumlah total dan paling banyak lima baris.
     *
     * @return list<array{kunci: string, judul: string, deskripsi: string, ikon: string, total: int, semua_url: ?string, baris: list<array{label: string, keterangan: string, url: string, aksi: string}>}>
     */
    private function perluTindakan(): array
    {
        $hariIni = today()->toDateString();
        $namaJadwal = fn (?JadwalPelatihan $jadwal): string => $jadwal?->pelatihan?->nama_pelatihan ?? 'Program tanpa nama';
        $relasiKelas = ['peserta:id_peserta,nama', 'jadwal.pelatihan:id_pelatihan,nama_pelatihan'];

        $kelompok = [
            [
                'kunci' => 'mitra',
                'judul' => 'Mitra menunggu verifikasi',
                'deskripsi' => 'Mitra belum bisa memasang lowongan sebelum diverifikasi.',
                'ikon' => 'building-2',
                'query' => Mitra::denganStatus(Mitra::STATUS_PENDING)->oldest('created_at'),
                'semua_url' => route('mitras.index', ['verifikasi' => 'menunggu']),
                'baris' => fn (Mitra $mitra): array => [
                    'label' => $mitra->nama_perusahaan ?: 'Perusahaan tanpa nama',
                    'keterangan' => 'Mendaftar '.$mitra->created_at?->translatedFormat('d M Y'),
                    'url' => route('mitras.show', $mitra),
                    'aksi' => 'Tinjau',
                ],
            ],
            [
                'kunci' => 'status_jadwal',
                'judul' => 'Status jadwal perlu diperbarui',
                'deskripsi' => 'Tanggal jadwal sudah lewat, tetapi statusnya belum diubah.',
                'ikon' => 'calendar',
                'query' => JadwalPelatihan::query()
                    ->with('pelatihan:id_pelatihan,nama_pelatihan')
                    ->where(fn ($query) => $query
                        ->where(fn ($mulai) => $mulai->where('status', 'tersedia')->whereDate('tanggal_mulai', '<=', $hariIni))
                        ->orWhere(fn ($selesai) => $selesai->where('status', '!=', 'selesai')->whereDate('tanggal_selesai', '<', $hariIni)))
                    ->orderBy('tanggal_mulai'),
                'semua_url' => null,
                'baris' => fn (JadwalPelatihan $jadwal): array => [
                    'label' => $namaJadwal($jadwal),
                    'keterangan' => ($jadwal->tanggal_selesai->lt(today())
                        ? 'Berakhir '.$jadwal->tanggal_selesai->translatedFormat('d M Y')
                        : 'Mulai '.$jadwal->tanggal_mulai->translatedFormat('d M Y')).', status masih '.$jadwal->status,
                    'url' => route('jadwal-pelatihan.edit', $jadwal),
                    'aksi' => 'Ubah status',
                ],
            ],
            [
                'kunci' => 'kelulusan',
                'judul' => 'Kelulusan belum ditetapkan',
                'deskripsi' => 'Pelatihan sudah berakhir, status peserta masih terdaftar atau aktif.',
                'ikon' => 'graduation-cap',
                'query' => KelasPelatihan::query()
                    ->with($relasiKelas)
                    ->whereIn('status', KelasPelatihan::STATUS_BERJALAN)
                    ->whereHas('jadwal', fn ($jadwal) => $jadwal->whereDate('tanggal_selesai', '<', $hariIni))
                    ->oldest('id_kelas'),
                'semua_url' => null,
                'baris' => fn (KelasPelatihan $kelas): array => [
                    'label' => $kelas->peserta?->nama ?? 'Peserta',
                    'keterangan' => $namaJadwal($kelas->jadwal).', berakhir '.$kelas->jadwal?->tanggal_selesai?->translatedFormat('d M Y'),
                    'url' => route('kelas-pelatihan.edit', $kelas),
                    'aksi' => 'Tetapkan',
                ],
            ],
            [
                'kunci' => 'sertifikat',
                'judul' => 'Lulus, sertifikat belum terbit',
                'deskripsi' => 'Peserta sudah lulus dan menunggu sertifikat untuk diunduh di aplikasi.',
                'ikon' => 'award',
                'query' => KelasPelatihan::query()
                    ->with($relasiKelas)
                    ->where('status', 'lulus')
                    ->whereNotExists(fn ($sertifikat) => $sertifikat->selectRaw('1')
                        ->from((new Sertifikat)->getTable())
                        ->whereColumn('id_peserta', 'kelas_pelatihan.id_peserta')
                        ->whereColumn('id_jadwal', 'kelas_pelatihan.id_jadwal'))
                    ->oldest('id_kelas'),
                'semua_url' => null,
                'baris' => fn (KelasPelatihan $kelas): array => [
                    'label' => $kelas->peserta?->nama ?? 'Peserta',
                    'keterangan' => $namaJadwal($kelas->jadwal),
                    'url' => route('sertifikat.create', ['id_peserta' => $kelas->id_peserta, 'id_jadwal' => $kelas->id_jadwal]),
                    'aksi' => 'Terbitkan',
                ],
            ],
            [
                'kunci' => 'jadwal_kosong',
                'judul' => 'Jadwal segera mulai tanpa peserta',
                'deskripsi' => 'Mulai dalam 7 hari, tetapi belum ada peserta yang terdaftar.',
                'ikon' => 'users',
                'query' => JadwalPelatihan::query()
                    ->with('pelatihan:id_pelatihan,nama_pelatihan')
                    ->where('status', '!=', 'selesai')
                    ->whereBetween('tanggal_mulai', [$hariIni, today()->addDays(7)->toDateString()])
                    ->doesntHave('kelas')
                    ->orderBy('tanggal_mulai'),
                'semua_url' => null,
                'baris' => fn (JadwalPelatihan $jadwal): array => [
                    'label' => $namaJadwal($jadwal),
                    'keterangan' => 'Mulai '.$jadwal->tanggal_mulai->translatedFormat('d M Y'),
                    'url' => route('jadwal-pelatihan.show', $jadwal),
                    'aksi' => 'Lihat',
                ],
            ],
        ];

        return array_map(function (array $grup): array {
            $total = (clone $grup['query'])->count();

            return [
                'kunci' => $grup['kunci'],
                'judul' => $grup['judul'],
                'deskripsi' => $grup['deskripsi'],
                'ikon' => $grup['ikon'],
                'total' => $total,
                'semua_url' => $grup['semua_url'],
                'baris' => $total === 0 ? [] : $grup['query']->take(5)->get()->map($grup['baris'])->all(),
            ];
        }, $kelompok);
    }
}
