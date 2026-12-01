<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstrukturResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'bidang_keahlian' => $this->whenLoaded('bidangKeahlian', fn () => $this->bidangKeahlian->pluck('nama')->all()),
            'jadwal' => $this->whenLoaded('jadwal'),
        ];
    }
}
