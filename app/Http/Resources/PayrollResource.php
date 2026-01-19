<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'periode' => $this->periode,
            'total_hari_kerja' => $this->total_hari_kerja,
            'jumlah_hadir' => $this->jumlah_hadir,
            'jumlah_terlambat' => $this->jumlah_terlambat,
            'jumlah_izin' => $this->jumlah_izin,
            'jumlah_sakit' => $this->jumlah_sakit,
            'jumlah_alpha' => $this->jumlah_alpha,
            'gaji_pokok' => $this->gaji_pokok,
            'tunjangan' => $this->tunjangan,
            'potongan_terlambat' => $this->potongan_terlambat,
            'potongan_alpha' => $this->potongan_alpha,
            'total_gaji' => $this->total_gaji,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}