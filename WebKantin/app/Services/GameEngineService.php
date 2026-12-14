<?php

namespace App\Services;

use App\Exceptions\GameException;
use App\Models\GamePlay;
use App\Models\GameReward;
use App\Models\Voucher;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Fase 16 — KantinCoins Games Hub: OTAK GAME (100% server-side).
 *
 * Prinsip yang dijaga ketat:
 *   1. RNG & persentase peluang HANYA dijalankan di sini (tabel `game_rewards`).
 *      Android cuma mengirim "saya mau main game X" dan menerima hasilnya —
 *      tidak ada angka peluang yang bocor ke klien.
 *   2. Cooldown: maksimum [DAILY_LIMIT] main per game dalam [WINDOW_HOURS] jam.
 *      Dihitung dari `game_plays`, dan divalidasi DI DALAM transaksi supaya
 *      double-tap tidak bisa menembus limit.
 *   3. Coins TERPISAH dari uang: hanya `wallets.coins` yang berubah. Tidak ada
 *      mutasi `available_balance`/`pending_balance` dan tidak ada jurnal —
 *      sehingga Escrow/Ledger (Fase 4) sama sekali tidak tersentuh.
 *   4. Stok hadiah (`game_rewards.stock`, NULL = tak terbatas) diturunkan di
 *      dalam lock yang sama, jadi tidak ada hadiah terjual melebihi stok.
 */
class GameEngineService
{
    /** Batas main per game per jendela waktu. */
    public const DAILY_LIMIT = 5;

    /** Panjang jendela cooldown (jam). */
    public const WINDOW_HOURS = 24;

    /** Masa berlaku voucher hasil game (hari). */
    public const VOUCHER_EXPIRY_DAYS = 30;

    /** Daftar game resmi (urutan dipakai juga oleh endpoint status). */
    public const SUPPORTED_GAMES = [
        'spin',
        'capit',
        'happy_jump',
        'math_quiz',
        'puzzle',
    ];

    /** Alias nama game dari klien agar tidak 422 hanya karena beda penulisan. */
    private const GAME_ALIASES = [
        'happyjump' => 'happy_jump',
        'happy-jump' => 'happy_jump',
        'mathquiz' => 'math_quiz',
        'math-quiz' => 'math_quiz',
    ];

    private const VOUCHER_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Main sekali. Melempar [GameException] bila ditolak (422/503).
     *
     * @return array{success: bool, result: string, amount: int, message: string, data: array<string, mixed>}
     */
    public function playGame(int $userId, string $gameType): array
    {
        $game = $this->normalizeGameType($gameType);

        if (! in_array($game, self::SUPPORTED_GAMES, true)) {
            throw new GameException('Game tidak tersedia. Pilih salah satu game di Games Hub.', 422);
        }

        return DB::transaction(function () use ($userId, $game) {
            // Lock dompet lebih dulu: mengurangi kontensi & mencegah race kondisi
            // saat dua permintaan datang bersamaan.
            $wallet = Wallet::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                $wallet = Wallet::create([
                    'user_id' => $userId,
                    'role' => Wallet::ROLE_SISWA,
                ]);
            }

            $used = $this->playsUsed($userId, $game);

            if ($used >= self::DAILY_LIMIT) {
                throw new GameException('Limit habis, tunggu besok.', 422);
            }

            $reward = $this->pickWeightedReward($game);

            if (! $reward) {
                throw new GameException('Hadiah untuk game ini belum tersedia. Coba lagi nanti.', 503);
            }

            $coinsBefore = (int) $wallet->coins;
            $coinsEarned = 0;
            $voucher = null;

            switch ($reward->reward_type) {
                case GameReward::TYPE_COINS:
                    $coinsEarned = max(0, (int) $reward->reward_value);
                    $wallet->addCoins($coinsEarned);
                    $message = $coinsEarned > 0
                        ? 'Selamat! Anda mendapat '.number_format($coinsEarned, 0, ',', '.').' Coins.'
                        : 'Selamat! Anda menang, tetapi nilai hadiahnya 0 Coins.';
                    break;

                case GameReward::TYPE_VOUCHER:
                    $voucher = $this->issueVoucher($userId, (float) $reward->reward_value);
                    $message = 'Selamat! Anda mendapat voucher potongan '
                        .'Rp'.number_format((float) $voucher->discount_amount, 0, ',', '.').'.';
                    break;

                default:
                    $reward->reward_type = GameReward::TYPE_ZONK;
                    $message = 'Belum beruntung. Coba lagi besok ya!';
                    break;
            }

            // Kurangi stok hadiah di dalam lock yang sama.
            if ($reward->stock !== null) {
                $reward->stock = max(0, (int) $reward->stock - 1);
                $reward->save();
            }

            $playedAt = now();

            GamePlay::create([
                'user_id' => $userId,
                'game_type' => $game,
                'played_at' => $playedAt,
            ]);

            $remaining = max(0, self::DAILY_LIMIT - ($used + 1));
            $nextAvailableAt = $remaining === 0
                ? $this->oldestPlayInWindow($userId, $game)?->copy()->addHours(self::WINDOW_HOURS)
                : null;

            if ($reward->reward_type === GameReward::TYPE_COINS && $coinsEarned > 0) {
                Log::info('GamesHub: coins ditambahkan', [
                    'user_id' => $userId,
                    'game' => $game,
                    'coins' => $coinsEarned,
                    'coins_total' => (int) $wallet->coins,
                ]);
            }

            return [
                'success' => true,
                'result' => $reward->reward_type,
                'amount' => $reward->reward_type === GameReward::TYPE_COINS
                    ? $coinsEarned
                    : (int) round((float) ($voucher->discount_amount ?? 0)),
                'message' => $message,
                'data' => [
                    'game_type' => $game,
                    'result' => $reward->reward_type,
                    'amount' => $reward->reward_type === GameReward::TYPE_COINS
                        ? $coinsEarned
                        : (int) round((float) ($voucher->discount_amount ?? 0)),
                    'coins_earned' => $coinsEarned,
                    'coins_before' => $coinsBefore,
                    'coins_total' => (int) $wallet->coins,
                    'voucher' => $voucher ? [
                        'code' => $voucher->code,
                        'discount_amount' => (float) $voucher->discount_amount,
                        'expired_at' => $voucher->expired_at?->toIso8601String(),
                    ] : null,
                    'played_at' => $playedAt->toIso8601String(),
                    'remaining_plays' => $remaining,
                    'next_available_at' => $nextAvailableAt?->toIso8601String(),
                ],
            ];
        });
    }

    /**
     * Status kuota main hari ini untuk semua game + saldo coins.
     *
     * @return array{success: bool, data: array<string, mixed>}
     */
    public function status(int $userId): array
    {
        $games = [];
        $now = now();

        foreach (self::SUPPORTED_GAMES as $game) {
            $plays = GamePlay::query()
                ->where('user_id', $userId)
                ->where('game_type', $game)
                ->where('played_at', '>=', $now->copy()->subHours(self::WINDOW_HOURS))
                ->orderBy('played_at')
                ->get(['played_at']);

            $used = $plays->count();
            $remaining = max(0, self::DAILY_LIMIT - $used);
            $nextAvailableAt = $remaining === 0 && $plays->isNotEmpty()
                ? $plays->first()->played_at?->copy()->addHours(self::WINDOW_HOURS)
                : null;

            $games[] = [
                'game_type' => $game,
                'limit' => self::DAILY_LIMIT,
                'used' => $used,
                'remaining' => $remaining,
                'next_available_at' => $nextAvailableAt?->toIso8601String(),
                'resets_in_seconds' => $nextAvailableAt ? max(0, (int) $now->diffInSeconds($nextAvailableAt, false)) : 0,
            ];
        }

        $wallet = Wallet::query()->where('user_id', $userId)->first();

        return [
            'success' => true,
            'data' => [
                'window_hours' => self::WINDOW_HOURS,
                'daily_limit' => self::DAILY_LIMIT,
                'coins' => (int) ($wallet->coins ?? 0),
                'games' => $games,
            ],
        ];
    }

    /** Sisa jatah main user untuk satu game (0..5). */
    public function remainingPlays(int $userId, string $gameType): int
    {
        $game = $this->normalizeGameType($gameType);

        if (! in_array($game, self::SUPPORTED_GAMES, true)) {
            return 0;
        }

        return max(0, self::DAILY_LIMIT - $this->playsUsed($userId, $game));
    }

    // ── Internals ────────────────────────────────────────────────────────

    /** Normalisasi nama game (trim, lowercase, underscore, alias). */
    public function normalizeGameType(string $raw): string
    {
        $key = strtolower(trim($raw));
        $key = preg_replace('/[\s]+/', '_', $key) ?? $key;

        return self::GAME_ALIASES[$key] ?? $key;
    }

    /** Jumlah main user untuk game ini di dalam jendela cooldown. */
    private function playsUsed(int $userId, string $game): int
    {
        return GamePlay::query()
            ->where('user_id', $userId)
            ->where('game_type', $game)
            ->where('played_at', '>=', now()->subHours(self::WINDOW_HOURS))
            ->count();
    }

    private function oldestPlayInWindow(int $userId, string $game): ?\Illuminate\Support\Carbon
    {
        return GamePlay::query()
            ->where('user_id', $userId)
            ->where('game_type', $game)
            ->where('played_at', '>=', now()->subHours(self::WINDOW_HOURS))
            ->orderBy('played_at')
            ->value('played_at')?->copy();
    }

    /**
     * Weighted random murni di server.
     *
     * Peluang hadiah = probability_weight / total bobot seluruh hadiah game
     * yang stoknya masih tersedia.
     */
    private function pickWeightedReward(string $game): ?GameReward
    {
        $rewards = GameReward::query()
            ->forGame($game)
            ->available()
            ->lockForUpdate()
            ->get();

        if ($rewards->isEmpty()) {
            return null;
        }

        $totalWeight = (int) $rewards->sum('probability_weight');

        if ($totalWeight <= 0) {
            return null;
        }

        $roll = random_int(1, $totalWeight);
        $cumulative = 0;

        foreach ($rewards as $reward) {
            $cumulative += (int) $reward->probability_weight;

            if ($roll <= $cumulative) {
                return $reward;
            }
        }

        return $rewards->last();
    }

    private function issueVoucher(int $userId, float $amount): Voucher
    {
        return Voucher::create([
            'user_id' => $userId,
            'code' => $this->generateVoucherCode(),
            'discount_amount' => max(0, (int) round($amount)),
            'is_used' => false,
            'expired_at' => now()->addDays(self::VOUCHER_EXPIRY_DAYS),
        ]);
    }

    /** Kode unik tanpa karakter ambigu (0/O, 1/I/L) + cek bentrok. */
    private function generateVoucherCode(): string
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $code = 'KC-'.$this->randomBlock(4).'-'.$this->randomBlock(4);

            if (! Voucher::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        // Fallback praktis (peluang hampir nol): gunakan microtime.
        return 'KC-'.strtoupper(substr(base_convert((string) time(), 10, 36), 0, 4))
            .'-'.strtoupper(substr(base_convert((string) hrtime(true), 10, 36), -4));
    }

    private function randomBlock(int $length): string
    {
        $max = strlen(self::VOUCHER_ALPHABET) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= self::VOUCHER_ALPHABET[random_int(0, $max)];
        }

        return $out;
    }
}
