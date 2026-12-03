<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JadwalPelatihanResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id_jadwal' => $this->id_jadwal,
            'id_pelatihan' => $this->id_pelatihan,
            'tanggal_mulai' => $this->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $this->tanggal_selesai?->format('Y-m-d'),
            'jam_mulai' => $this->jam_mulai,
            'jam_selesai' => $this->jam_selesai,
            'id_instruktur' => $this->id_instruktur,
            'id_ruangan_workshop' => $this->id_ruangan_workshop,
            // Tabel jadwal tidak punya kolom tempat; mobile membaca nama ruangan dari sini.
            'tempat' => $this->relationLoaded('ruanganWorkshop') ? $this->ruanganWorkshop?->nama_ruangan : null,
            'status' => $this->status,
            'pelatihan' => $this->whenLoaded('pelatihan'),
            'instruktur' => $this->whenLoaded('instruktur'),
            'ruangan_workshop' => $this->whenLoaded('ruanganWorkshop'),
        ];
    }
}
