<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    /**
     * Transform the menu resource into an array for API responses.
     * 
     * CRITICAL: The `gambar` (image) field is returned as an ABSOLUTE URL
     * so that Android's Coil library can load it correctly.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'kantin_id'   => $this->kantin_id,
            'nama_menu'   => $this->nama_menu,
            'deskripsi'   => $this->deskripsi,
            'harga'       => (float) $this->harga,
            'gambar'      => $this->gambar 
                                ? (str_starts_with($this->gambar, 'http') 
                                    ? $this->gambar 
                                    : asset('storage/' . $this->gambar))
                                : null,
            'kantin'      => new KantinResource($this->whenLoaded('kantin')),

            /*
             * Fase 10 — stok dipakai aplikasi Android untuk menampilkan overlay
             * "Stok Habis". NULL berarti TIDAK DIBATASI (konvensi Fase 5.2),
             * 0 berarti habis. Hanya field tambahan, tidak mengubah kontrak lama.
             */
            'stok'        => $this->stok === null ? null : (int) $this->stok,
        ];
    }
}

