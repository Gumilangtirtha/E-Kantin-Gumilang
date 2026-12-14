<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kegagalan layanan chatbot Gemini (konfigurasi kosong, koneksi gagal,
 * kuota habis, atau balasan tidak bisa dibaca).
 *
 * Pesan exception ini AMAN ditampilkan ke pengguna: tidak pernah memuat
 * API key maupun isi request mentah.
 */
class GeminiChatException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 503)
    {
        parent::__construct($message);
    }

    /** Kode HTTP yang pantas dikembalikan ke klien. */
    public function status(): int
    {
        return $this->status;
    }
}
