<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJadwalPelatihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pelatihan' => 'sometimes|required|exists:daftar_pelatihan,id_pelatihan',
            'id_angkatan' => 'sometimes|required|exists:angkatan,id_angkatan',
            'tanggal_mulai' => 'sometimes|required|date',
            'tanggal_selesai' => 'sometimes|required|date|after_or_equal:tanggal_mulai',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'id_instruktur' => 'nullable|exists:instruktur,id',
            'id_ruangan_workshop' => 'nullable|exists:ruangan_workshop,id',
            'status' => 'nullable|in:tersedia,berlangsung,selesai',
        ];
    }
}
