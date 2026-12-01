<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MitraController extends Controller
{
    public function index(Request $request): View
    {
        $query = Mitra::with('user:id,email')->withCount('lowongan');

        // Filter Pencarian (Nama Perusahaan, Bidang Usaha, Kota, Provinsi, No Telp)
        if ($request->filled('search')) {
            $like = $this->likePattern($request->string('search')->toString());
            $query->where(function ($q) use ($like) {
                $q->where('nama_perusahaan', 'like', $like)
                    ->orWhere('nama', 'like', $like)
                    ->orWhere('bidang_usaha', 'like', $like)
                    ->orWhere('kota', 'like', $like)
                    ->orWhere('provinsi', 'like', $like)
                    ->orWhere('no_telp', 'like', $like)
                    ->orWhere('jabatan_pic', 'like', $like);
            });
        }

        // Filter Berdasarkan Jenis Mitra
        if ($request->filled('jenis_mitra')) {
            $query->where('jenis_mitra', $request->jenis_mitra);
        }

        $status = $request->input('verifikasi') === 'menunggu' ? Mitra::STATUS_PENDING : $request->input('status');
        if (array_key_exists((string) $status, Mitra::STATUS_LABEL)) {
            $query->denganStatus($status);
        }

        $jumlahPerStatus = collect(Mitra::STATUS_LABEL)
            ->map(fn (string $label, string $kunci): int => Mitra::query()->denganStatus($kunci)->count());

        // Ambil daftar jenis mitra unik untuk opsi dropdown filter
        $jenisMitraList = Mitra::distinct()->whereNotNull('jenis_mitra')->pluck('jenis_mitra');

        // Ambil data terbaru dengan pagination & pertahankan query string URL
        $mitras = $query->latest('id_mitra')
            ->paginate(10)
            ->withQueryString();

        return view('mitras.index', compact('mitras', 'jenisMitraList', 'jumlahPerStatus'));
    }

    public function show(int $id): View
    {
        $mitra = Mitra::with(['user', 'verifiedBy'])->findOrFail($id);

        return view('mitras.show', compact('mitra'));
    }

    public function updateStatus(Request $request, Mitra $mitra): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Mitra::STATUS_LABEL))],
            'alasan_penolakan' => ['nullable', 'required_if:status,'.Mitra::STATUS_DITOLAK, 'string', 'max:500'],
        ], [
            'status.required' => 'Pilih status verifikasi.',
            'status.in' => 'Status verifikasi tidak dikenal.',
            'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $status = $validated['status'];
        $isVerified = $status === Mitra::STATUS_TERVERIFIKASI;
        $isDitolak = $status === Mitra::STATUS_DITOLAK;
        $tetapTerverifikasi = $isVerified && $mitra->is_verified;

        $mitra->update([
            'is_verified' => $isVerified,
            'verified_at' => $isVerified ? ($tetapTerverifikasi ? $mitra->verified_at : now()) : null,
            'verified_by' => $isVerified ? ($tetapTerverifikasi ? $mitra->verified_by : $request->user()->id) : null,
            'ditolak_at' => $isDitolak ? now() : null,
            'alasan_penolakan' => $isDitolak ? $validated['alasan_penolakan'] : null,
        ]);

        $pesan = match ($status) {
            Mitra::STATUS_TERVERIFIKASI => 'Mitra terverifikasi dan kini dapat mengelola lowongan.',
            Mitra::STATUS_DITOLAK => 'Pengajuan mitra ditolak.',
            default => 'Status mitra dikembalikan ke Pending.',
        };

        return redirect()->route('mitras.show', $mitra)->with('success', $pesan);
    }

    public function downloadDocument(Mitra $mitra, string $document): StreamedResponse
    {
        $path = match ($document) {
            'legalitas' => $mitra->surat_legalitas_path,
            'permohonan' => $mitra->surat_permohonan_kerjasama_path,
        };

        abort_unless($path && Storage::exists($path), 404);

        return Storage::download($path, $document.'-'.$mitra->id_mitra.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
