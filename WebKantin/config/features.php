<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Saklar Fitur (Fase 8)
    |--------------------------------------------------------------------------
    |
    | `require_face_verification` menyalakan gerbang verifikasi wajah pada
    | checkout. Bisa dimatikan sementara lewat .env
    | (FACE_VERIFICATION_REQUIRED=false) tanpa mengubah kode.
    |
    */

    'require_face_verification' => (bool) env('FACE_VERIFICATION_REQUIRED', true),

    /** Batas ukuran foto verifikasi (KB). */
    'face_photo_max_kb' => (int) env('FACE_PHOTO_MAX_KB', 3072),

    /*
    |--------------------------------------------------------------------------
    | Konversi KantinCoins (Fase 18)
    |--------------------------------------------------------------------------
    |
    | 1 KantinCoin = Rp 100 saat dipakai sebagai potongan harga di checkout.
    | Coins TIDAK PERNAH menyentuh escrow/ledger; nilainya hanya mengurangi
    | `total_harga` sebelum `holdEscrow()` dipanggil.
    |
    */
    'coin_to_rupiah' => (int) env('COIN_TO_RUPIAH', 100),

];
