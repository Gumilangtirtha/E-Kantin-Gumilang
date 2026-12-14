<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Financial Core (Fase 4)
|--------------------------------------------------------------------------
| Dipakai oleh Escrow + Double-Entry Ledger.
|
| Alur dana pesanan (ringkas, diterapkan pada tahap 4.2):
|   saldo siswa ──(debit)──► pending_balance platform/kantin (escrow)
|   escrow ──────(credit)─► available_balance kantin setelah pesanan selesai
|
| Persentase komisi dipakai untuk memisahkan bagian platform dan bagian kantin.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Komisi platform (%)
    |--------------------------------------------------------------------------
    | Diambil dari total pesanan. Contoh: transaksi Rp100.000 dengan 5% berarti
    | Rp95.000 untuk kantin dan Rp5.000 untuk platform.
    */
    'platform_fee_percentage' => 5.0,

    /*
    |--------------------------------------------------------------------------
    | Email admin platform
    |--------------------------------------------------------------------------
    | Satu-satunya akun yang boleh membuka panel pengaturan kantin dan yang
    | menerima jurnal komisi platform.
    */
    'admin_email' => env('FINANCE_ADMIN_EMAIL', 'tirthaperdana@gmail.com'),

    /*
    |--------------------------------------------------------------------------
    | Akun suspense (pintu masuk uang eksternal)
    |--------------------------------------------------------------------------
    | Top-up dari payment gateway dicatat sebagai: DEBIT dompet suspense,
    | CREDIT dompet siswa. Saldo suspense boleh negatif — ia mewakili dana
    | yang sudah diterima platform dari gateway tetapi belum "dimiliki" siswa.
    */
    'suspense_email' => env('FINANCE_SUSPENSE_EMAIL', 'suspense@ekantin.local'),

    /*
    |--------------------------------------------------------------------------
    | Sanksi (Fase 5.1)
    |--------------------------------------------------------------------------
    | Akun dibekukan sementara bila jumlah strike AKTIF mencapai `strike_limit`.
    | Satu strike berlaku `strike_ttl_days` hari sejak dibuat.
    */
    'strike_limit' => (int) env('FINANCE_STRIKE_LIMIT', 3),

    'strike_ttl_days' => (int) env('FINANCE_STRIKE_TTL_DAYS', 30),

    /** SLA default (menit) bila kantin belum punya nilai sendiri. */
    'default_sla_accept_minutes' => (int) env('FINANCE_DEFAULT_SLA_ACCEPT', 2),

];
