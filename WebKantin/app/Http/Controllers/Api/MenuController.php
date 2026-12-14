<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    /**
     * GET /api/menu atau /api/menus
     *
     * Query params opsional:
     *   ?kantin_id=1  → filter menu by kantin
     *   ?discounted=1 → hanya menu dengan diskon > 0
     */
    public function index(Request $request): JsonResponse
    {
        $query = Menu::with('kantin');

        if ($request->filled('kantin_id')) {
            $query->where('kantin_id', $request->integer('kantin_id'));
        }

        if ($request->boolean('discounted')) {
            $query->discounted();
        }

        $menus = $query->get();

        return response()->json([
            'success' => true,
            'data'    => MenuResource::collection($menus),
        ], 200);
    }

    /**
     * GET /api/menu/{id} atau /api/menus/{id}
     *
     * Route ini belum terdaftar di api.php; method disiapkan untuk penggunaan mendatang.
     */
    public function show(int $id): JsonResponse
    {
        $menu = Menu::with('kantin')->find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new MenuResource($menu),
        ], 200);
    }
}
