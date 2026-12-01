<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use App\Models\DaftarPelatihan;
use App\Models\Instruktur;
use App\Models\JadwalPelatihan;
use App\Models\RuanganWorkshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPelatihanController extends Controller
{
    public function index(Request $request): View
    {
        // 1. Inisialisasi Query Utama untuk Tabel
        $query = JadwalPelatihan::with(['pelatihan:id_pelatihan,nama_pelatihan,kuota', 'angkatan:id_angkatan,nama', 'instruktur:id,nama', 'ruanganWorkshop:id,nama_ruangan'])
            ->withCount('kelas');

        // 2. Filter Pencarian Keyword (Nama Pelatihan, Instruktur, Tempat)
        if ($request->filled('search')) {
            $like = $this->likePattern($request->string('search')->toString());
            $query->where(function ($q) use ($like) {
                $q->whereIn('id_ruangan_workshop', RuanganWorkshop::select('id')->where('nama_ruangan', 'like', $like))
                    ->orWhereIn('id_instruktur', Instruktur::select('id')->where('nama', 'like', $like))
                    ->orWhereIn('id_pelatihan', DaftarPelatihan::select('id_pelatihan')->where('nama_pelatihan', 'like', $like));
            });
        }

        // 3. Filter Status Kelas (tersedia, berlangsung, selesai)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('id_angkatan')) {
            $query->where('id_angkatan', $request->integer('id_angkatan'));
        }

        // 4. Hitung Statistik Metrics langsung dari DB (Biar Angka Card Atas Gak Jadi 0)
        $statusCounts = JadwalPelatihan::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $countBerlangsung = (int) ($statusCounts['berlangsung'] ?? 0);
        $countTersedia = (int) ($statusCounts['tersedia'] ?? 0);
        $countSelesai = (int) ($statusCounts['selesai'] ?? 0);

        // 5. Paginate Data & Tahan Parameter URL saat Pindah Halaman
        $jadwals = $query->latest('id_jadwal')
            ->paginate(10)
            ->withQueryString();

        $angkatans = Angkatan::orderByDesc('tahun')->orderBy('nama')->get(['id_angkatan', 'nama']);

        return view('jadwal-pelatihan.index', compact(
            'jadwals',
            'angkatans',
            'countBerlangsung',
            'countTersedia',
            'countSelesai'
        ));
    }

    public function create(): View
    {
        $pelatihans = DaftarPelatihan::with('durasi')->orderBy('nama_pelatihan')->get();
        $instrukturs = Instruktur::with('bidangKeahlian:id,nama')->orderBy('nama')->get();
        $ruanganWorkshops = RuanganWorkshop::orderBy('nama_ruangan')->get();
        $angkatans = Angkatan::orderByDesc('tahun')->orderBy('nama')->get();

        return view('jadwal-pelatihan.create', compact('pelatihans', 'instrukturs', 'ruanganWorkshops', 'angkatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_pelatihan' => 'required|exists:daftar_pelatihan,id_pelatihan',
            'id_angkatan' => 'required|exists:angkatan,id_angkatan',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'id_instruktur' => 'required|exists:instruktur,id',
            'id_ruangan_workshop' => 'required|exists:ruangan_workshop,id',
            'status' => 'required|in:tersedia,berlangsung,selesai',
        ], [
            'id_pelatihan.required' => 'Program pelatihan wajib dipilih.',
            'id_angkatan.required' => 'Angkatan wajib dipilih.',
            'id_angkatan.exists' => 'Angkatan yang dipilih tidak terdaftar.',
            'tanggal_mulai.required' => 'Tanggal mulai pelatihan wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai pelatihan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid (contoh: 08:00).',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid (contoh: 15:30).',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'id_instruktur.required' => 'Instruktur pembimbing wajib dipilih.',
            'id_instruktur.exists' => 'Instruktur yang dipilih tidak terdaftar.',
            'id_ruangan_workshop.required' => 'Ruangan workshop wajib dipilih.',
            'id_ruangan_workshop.exists' => 'Ruangan workshop yang dipilih tidak terdaftar.',
        ]);

        JadwalPelatihan::pastikanTidakBentrok($validated);

        JadwalPelatihan::create($validated);

        return redirect()->route('jadwal-pelatihan.index')->with('success', 'Batch jadwal pelatihan berhasil ditambahkan.');
    }

    public function show(int $id): View
    {
        $jadwal = JadwalPelatihan::with(['pelatihan', 'angkatan', 'instruktur', 'ruanganWorkshop', 'kelas.peserta.user', 'absensi', 'sertifikat', 'hariLibur'])->findOrFail($id);

        return view('jadwal-pelatihan.show', compact('jadwal'));
    }

    public function edit(int $id): View
    {
        $jadwal = JadwalPelatihan::findOrFail($id);
        $pelatihans = DaftarPelatihan::with('durasi')->orderBy('nama_pelatihan')->get();
        $instrukturs = Instruktur::with('bidangKeahlian:id,nama')->orderBy('nama')->get();
        $ruanganWorkshops = RuanganWorkshop::orderBy('nama_ruangan')->get();
        $angkatans = Angkatan::orderByDesc('tahun')->orderBy('nama')->get();

        return view('jadwal-pelatihan.edit', compact('jadwal', 'pelatihans', 'ruanganWorkshops', 'instrukturs', 'angkatans'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $jadwal = JadwalPelatihan::findOrFail($id);

        $validated = $request->validate([
            'id_pelatihan' => 'required|exists:daftar_pelatihan,id_pelatihan',
            'id_angkatan' => 'required|exists:angkatan,id_angkatan',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'id_instruktur' => 'required|exists:instruktur,id',
            'id_ruangan_workshop' => 'required|exists:ruangan_workshop,id',
            'status' => 'required|in:tersedia,berlangsung,selesai',
        ], [
            'id_pelatihan.required' => 'Program pelatihan wajib dipilih.',
            'id_angkatan.required' => 'Angkatan wajib dipilih.',
            'id_angkatan.exists' => 'Angkatan yang dipilih tidak terdaftar.',
            'tanggal_mulai.required' => 'Tanggal mulai pelatihan wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai pelatihan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid (contoh: 08:00).',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid (contoh: 15:30).',
            'id_instruktur.required' => 'Instruktur pembimbing wajib dipilih.',
            'id_instruktur.exists' => 'Instruktur yang dipilih tidak terdaftar.',
            'id_ruangan_workshop.required' => 'Ruangan workshop wajib dipilih.',
            'id_ruangan_workshop.exists' => 'Ruangan workshop yang dipilih tidak terdaftar.',
        ]);

        JadwalPelatihan::pastikanTidakBentrok($validated, $jadwal);

        $jadwal->update($validated);

        return redirect()->route('jadwal-pelatihan.index')->with('success', 'Batch jadwal pelatihan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $jadwal = JadwalPelatihan::findOrFail($id);
        $jadwal->delete();

        return redirect()->route('jadwal-pelatihan.index')->with('success', 'Batch jadwal pelatihan berhasil dihapus.');
    }
}
