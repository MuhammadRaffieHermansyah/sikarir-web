<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJadwalPelatihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pelatihan' => 'required|exists:daftar_pelatihan,id_pelatihan',
            'id_angkatan' => 'required|exists:angkatan,id_angkatan',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'id_instruktur' => 'nullable|exists:instruktur,id',
            'id_ruangan_workshop' => 'nullable|exists:ruangan_workshop,id',
            'status' => 'nullable|in:tersedia,berlangsung,selesai',
        ];
    }
}
