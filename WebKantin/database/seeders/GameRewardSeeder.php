<?php

namespace Database\Seeders;

use App\Models\GameReward;
use Illuminate\Database\Seeder;

/**
 * Fase 16 — konfigurasi peluang KantinCoins Games Hub.
 *
 * Bobot bersifat RELATIF (peluang = bobot / total bobot per game).
 * Contoh Spin: total bobot 100 → Zonk 60%, 100 Coins 25%, 500 Coins 10%,
 * 1000 Coins 4%, Voucher 1%.
 *
 * Seeder ini idempoten: menjalankan ulang tidak menggandakan baris, tetapi
 * memperbarui bobot/nilai/stok sesuai definisi di bawah.
 */
class GameRewardSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->rewards() as $row) {
            GameReward::updateOrCreate(
                [
                    'game_type' => $row['game_type'],
                    'reward_type' => $row['reward_type'],
                    'reward_value' => $row['reward_value'],
                ],
                [
                    'probability_weight' => $row['probability_weight'],
                    'stock' => $row['stock'],
                ]
            );
        }
    }

    /** @return array<int, array{game_type: string, reward_type: string, reward_value: int, probability_weight: int, stock: int|null}> */
    private function rewards(): array
    {
        $zonk = GameReward::TYPE_ZONK;
        $coins = GameReward::TYPE_COINS;
        $voucher = GameReward::TYPE_VOUCHER;

        return [
            // ── SPIN (total bobot 100) ───────────────────────────────────
            ['game_type' => 'spin', 'reward_type' => $zonk, 'reward_value' => 0, 'probability_weight' => 60, 'stock' => null],
            ['game_type' => 'spin', 'reward_type' => $coins, 'reward_value' => 100, 'probability_weight' => 25, 'stock' => null],
            ['game_type' => 'spin', 'reward_type' => $coins, 'reward_value' => 500, 'probability_weight' => 10, 'stock' => null],
            ['game_type' => 'spin', 'reward_type' => $coins, 'reward_value' => 1000, 'probability_weight' => 4, 'stock' => null],
            ['game_type' => 'spin', 'reward_type' => $voucher, 'reward_value' => 2000, 'probability_weight' => 1, 'stock' => 100],

            // ── CAPIT (claw machine; total bobot 100) ───────────────────
            ['game_type' => 'capit', 'reward_type' => $zonk, 'reward_value' => 0, 'probability_weight' => 55, 'stock' => null],
            ['game_type' => 'capit', 'reward_type' => $coins, 'reward_value' => 50, 'probability_weight' => 25, 'stock' => null],
            ['game_type' => 'capit', 'reward_type' => $coins, 'reward_value' => 200, 'probability_weight' => 12, 'stock' => null],
            ['game_type' => 'capit', 'reward_type' => $coins, 'reward_value' => 500, 'probability_weight' => 7, 'stock' => null],
            ['game_type' => 'capit', 'reward_type' => $voucher, 'reward_value' => 3000, 'probability_weight' => 1, 'stock' => 100],

            // ── HAPPY JUMP (total bobot 100) ────────────────────────────
            ['game_type' => 'happy_jump', 'reward_type' => $zonk, 'reward_value' => 0, 'probability_weight' => 50, 'stock' => null],
            ['game_type' => 'happy_jump', 'reward_type' => $coins, 'reward_value' => 50, 'probability_weight' => 25, 'stock' => null],
            ['game_type' => 'happy_jump', 'reward_type' => $coins, 'reward_value' => 150, 'probability_weight' => 15, 'stock' => null],
            ['game_type' => 'happy_jump', 'reward_type' => $coins, 'reward_value' => 400, 'probability_weight' => 9, 'stock' => null],
            ['game_type' => 'happy_jump', 'reward_type' => $voucher, 'reward_value' => 2000, 'probability_weight' => 1, 'stock' => 100],

            // ── MATH QUIZ (total bobot 100) ─────────────────────────────
            ['game_type' => 'math_quiz', 'reward_type' => $zonk, 'reward_value' => 0, 'probability_weight' => 45, 'stock' => null],
            ['game_type' => 'math_quiz', 'reward_type' => $coins, 'reward_value' => 75, 'probability_weight' => 30, 'stock' => null],
            ['game_type' => 'math_quiz', 'reward_type' => $coins, 'reward_value' => 250, 'probability_weight' => 15, 'stock' => null],
            ['game_type' => 'math_quiz', 'reward_type' => $coins, 'reward_value' => 750, 'probability_weight' => 9, 'stock' => null],
            ['game_type' => 'math_quiz', 'reward_type' => $voucher, 'reward_value' => 2500, 'probability_weight' => 1, 'stock' => 100],

            // ── PUZZLE (total bobot 100) ────────────────────────────────
            ['game_type' => 'puzzle', 'reward_type' => $zonk, 'reward_value' => 0, 'probability_weight' => 55, 'stock' => null],
            ['game_type' => 'puzzle', 'reward_type' => $coins, 'reward_value' => 100, 'probability_weight' => 25, 'stock' => null],
            ['game_type' => 'puzzle', 'reward_type' => $coins, 'reward_value' => 300, 'probability_weight' => 12, 'stock' => null],
            ['game_type' => 'puzzle', 'reward_type' => $coins, 'reward_value' => 800, 'probability_weight' => 7, 'stock' => null],
            ['game_type' => 'puzzle', 'reward_type' => $voucher, 'reward_value' => 3000, 'probability_weight' => 1, 'stock' => 100],
        ];
    }
}
