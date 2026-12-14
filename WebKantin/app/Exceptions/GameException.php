<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Fase 16 — kegagalan alur Games Hub (game tidak dikenal, cooldown habis,
 * hadiah belum dikonfigurasi).
 *
 * Pesan exception ini AMAN ditampilkan ke pengguna.
 */
class GameException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    /** Kode HTTP yang pantas dikembalikan ke klien. */
    public function status(): int
    {
        return $this->status;
    }
}
