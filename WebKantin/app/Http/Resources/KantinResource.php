<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KantinResource extends JsonResource
{
    /**
     * Transform the kantin resource into an array for API responses.
     * This is consumed by the Android app (Kotlin/Coil).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'nama'         => $this->nama,
            'nama_kantin'  => $this->nama,
            'deskripsi'    => $this->deskripsi,
            'rating'       => (float) $this->rating,
            'is_open'      => method_exists($this->resource, 'isCurrentlyOpen') ? (bool) $this->resource->isCurrentlyOpen() : (bool) $this->is_open,
            'jam_buka'     => $this->jam_buka ? \Illuminate\Support\Str::of($this->jam_buka)->substr(0, 5)->toString() : null,
            'jam_tutup'    => $this->jam_tutup ? \Illuminate\Support\Str::of($this->jam_tutup)->substr(0, 5)->toString() : null,
            'hari_libur'   => $this->hari_libur,
            'gambar'       => $this->gambar
                                ? (str_starts_with($this->gambar, 'http')
                                    ? $this->gambar
                                    : asset('storage/' . $this->gambar))
                                : null,
            'menus_count'  => $this->whenCounted('menus'),
            'menus'        => MenuResource::collection($this->whenLoaded('menus')),
        ];
    }
}

