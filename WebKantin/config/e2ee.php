<?php

/*
|--------------------------------------------------------------------------
| E2EE (End-to-End Encryption) — Tahap 1: Key Exchange
|--------------------------------------------------------------------------
| Kunci disimpan sebagai Base64 satu baris (tanpa header PEM) supaya aman
| ditaruh di .env yang tidak mendukung newline dengan baik.
|
| Generate kuncinya: php artisan e2ee:generate-server-key
| Lihat kunci publik : GET /api/keys/server-public
*/

return [

    // Label algoritma yang dikirim ke client (informasi, bukan dipakai verifikasi).
    'algorithm' => env('E2EE_ALGORITHM', 'RSA-2048'),

    // Private key server (PKCS#8, Base64). JANGAN pernah dikirim ke client.
    'server_private_key' => env('E2EE_SERVER_PRIVATE_KEY'),

    // Public key server (X.509 SPKI, Base64) — boleh diketahui publik.
    'server_public_key' => env('E2EE_SERVER_PUBLIC_KEY'),

];
