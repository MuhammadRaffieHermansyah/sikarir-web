<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DaftarPelatihanResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id_pelatihan' => $this->id_pelatihan, 'id_admin' => $this->id_admin, 'nama_pelatihan' => $this->nama_pelatihan, 'deskripsi_pelatihan' => $this->deskripsi_pelatihan, 'gambar_url' => $this->gambar_url, 'id_durasi' => $this->id_durasi, 'durasi' => $this->whenLoaded('durasi'), 'kuota' => $this->kuota, 'admin' => $this->whenLoaded('admin'), 'instruktur' => $this->whenLoaded('jadwalTerbaru', fn () => $this->jadwalTerbaru?->instruktur), 'jadwal' => $this->whenLoaded('jadwal'),
            'terisi' => $this->when($this->hasTerisi(), fn () => (int) $this->terisi),
            'sisa_kuota' => $this->when($this->hasTerisi(), fn () => max((int) $this->kuota - (int) $this->terisi, 0)),
        ];
    }

    private function hasTerisi(): bool
    {
        return array_key_exists('terisi', $this->resource->getAttributes());
    }
}
