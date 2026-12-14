<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GameException;
use App\Http\Controllers\Controller;
use App\Services\GameEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fase 16 — KantinCoins Games Hub (API).
 *
 *   POST /api/games/{gameType}/play   → main sekali (RNG di server)
 *   GET  /api/games/status            → sisa kuota hari ini + saldo coins
 *
 * Keduanya dilindungi `auth:sanctum`; seluruh perhitungan hadiah ada di
 * [GameEngineService] sehingga klien tidak bisa memaksa hasil.
 */
class GameController extends Controller
{
    public function __construct(private readonly GameEngineService $engine)
    {
    }

    public function play(Request $request, string $gameType): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir, silakan login ulang.',
            ], 401);
        }

        $game = $this->engine->normalizeGameType($gameType);

        try {
            return response()->json($this->engine->playGame((int) $user->id, $game), 200);
        } catch (GameException $e) {
            $payload = [
                'success' => false,
                'message' => $e->getMessage(),
            ];

            if (in_array($game, GameEngineService::SUPPORTED_GAMES, true)) {
                $payload['remaining_plays'] = $this->engine->remainingPlays((int) $user->id, $game);
            }

            return response()->json($payload, $e->status());
        } catch (Throwable $e) {
            Log::error('GamesHub: kesalahan tak terduga saat main', [
                'user_id' => $user->id,
                'game' => $game,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Games Hub sedang bermasalah. Silakan coba lagi.',
            ], 500);
        }
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir, silakan login ulang.',
            ], 401);
        }

        try {
            return response()->json($this->engine->status((int) $user->id), 200);
        } catch (Throwable $e) {
            Log::error('GamesHub: gagal membaca status', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat memuat status Games Hub.',
            ], 500);
        }
    }
}
