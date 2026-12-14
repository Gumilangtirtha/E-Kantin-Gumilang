<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function verifyToken(string $token): bool
    {
        try {
            $response = Http::asForm()->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                [
                    'secret' => env('TURNSTILE_SECRET_KEY'),
                    'response' => $token,
                ]
            );

            return $response->successful() && ($response->json('success') === true);
        } catch (\Throwable $e) {
            Log::error('Turnstile verification failed: ' . $e->getMessage());
            return false;
        }
    }
}
