<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Mode (Fase 6.2)
    |--------------------------------------------------------------------------
    |
    | Mengaktifkan endpoint POST /api/demo/login yang melewati CAPTCHA agar
    | aplikasi Android versi DEBUG bisa berpindah akun demo dengan satu ketukan.
    |
    | Hanya akun dengan email di `email_domain` yang dilayani, sehingga akun
    | asli (guru/siswa/kantin sungguhan) tetap WAJIB lewat /api/login + CAPTCHA.
    |
    | JANGAN pernah menyalakan ini di server produksi.
    |
    */

    'enabled' => (bool) env('DEMO_MODE', env('APP_ENV', 'production') === 'local'),

    'email_domain' => env('DEMO_EMAIL_DOMAIN', 'demo.ekantin.test'),

    'password' => env('DEMO_PASSWORD', 'demo12345'),

    /*
    | Target saldo tiap siswa saat "Simulate Rush Hour" mencentang opsi isi
    | saldo. Dana masuk lewat akun suspense (jurnal, bukan UPDATE langsung)
    | supaya double-entry tetap seimbang selama demo.
    */
    'simulator_topup' => (int) env('DEMO_SIMULATOR_TOPUP', 1_000_000),

];
