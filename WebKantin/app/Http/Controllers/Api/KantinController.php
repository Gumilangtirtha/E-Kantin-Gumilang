<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KantinResource;
use App\Http\Resources\MenuResource;
use App\Models\Kantin;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KantinController extends Controller
{
    private function computeIsOpenDynamic(?Kantin $kantin): ?bool
    {
        if (!$kantin) {
            return null;
        }

        if (!$kantin->jam_buka || !$kantin->jam_tutup) {
            return (bool) $kantin->is_open;
        }

        $now = Carbon::now('Asia/Jakarta');
        $todayName = $now->locale('id')->isoFormat('dddd');

        if (!empty($kantin->hari_libur)) {
            $liburDays = array_map('trim', explode(',', $kantin->hari_libur));
            foreach ($liburDays as $libur) {
                if ($libur !== '' && strcasecmp($libur, $todayName) === 0) {
                    return false;
                }
            }
        }

        try {
            $openTime = Carbon::createFromFormat('H:i:s', substr((string) $kantin->jam_buka, 0, 8), 'Asia/Jakarta');
            $closeTime = Carbon::createFromFormat('H:i:s', substr((string) $kantin->jam_tutup, 0, 8), 'Asia/Jakarta');
        } catch (\Throwable $e) {
            return (bool) $kantin->is_open;
        }

        $openTime->setDate($now->year, $now->month, $now->day);
        $closeTime->setDate($now->year, $now->month, $now->day);

        return $now->between($openTime, $closeTime);
    }

    /**
     * GET /api/kantin or /api/kantins
     * Returns all kantins with eager-loaded relationships (menus) and menu count.
     */
    public function index(Request $request): JsonResponse
    {
        $kantins = Kantin::with('menus')->withCount('menus')->get();
        $kantins->each(function ($kantin) {
            $kantin->setAttribute('is_open', $this->computeIsOpenDynamic($kantin));
        });

        return response()->json([
            'success' => true,
            'data'    => KantinResource::collection($kantins),
        ], 200);
    }

    /**
     * GET /api/kantin/{id} or /api/kantins/{id}
     * Returns a specific kantin by ID.
     */
    public function show(int $id): JsonResponse
    {
        $kantin = Kantin::with('menus')->withCount('menus')->find($id);

        if (!$kantin) {
            return response()->json([
                'success' => false,
                'message' => 'Kantin tidak ditemukan.',
            ], 404);
        }

        $kantin->setAttribute('is_open', $this->computeIsOpenDynamic($kantin));

        return response()->json([
            'success' => true,
            'data'    => new KantinResource($kantin),
        ], 200);
    }

    /**
     * GET /api/kantin/{id}/menus or /api/kantins/{id}/menus
     * Returns all menus for a specific kantin.
     */
    public function menusByKantin(int $id): JsonResponse
    {
        $kantin = Kantin::with('menus')->find($id);

        if (!$kantin) {
            return response()->json([
                'success' => false,
                'message' => 'Kantin tidak ditemukan.',
            ], 404);
        }

        $kantin->setAttribute('is_open', $this->computeIsOpenDynamic($kantin));

        return response()->json([
            'success' => true,
            'data'    => [
                'kantin' => new KantinResource($kantin->loadCount('menus')),
                'menus'  => MenuResource::collection($kantin->menus),
            ],
        ], 200);
    }
}

