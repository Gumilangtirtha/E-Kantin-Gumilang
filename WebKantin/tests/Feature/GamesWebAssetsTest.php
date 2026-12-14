<?php

/**
 * Fase 19 — game HTML5 di host Laravel (dimuat WebView).
 *
 * ATURAN YANG DIJAGA:
 *   • Kelima halaman ada di `public/games/` dan memakai runtime bersama
 *     `assets/game.js` (bridge token + fetch API).
 *   • Halaman TIDAK boleh menyimpan aturan hadiah: hadiah hanya dari
 *     `POST /api/games/{type}/play`. Test ini memastikan setiap halaman
 *     benar-benar memanggil `EK.play` dengan tipe yang sesuai.
 */
it('ships all five html5 games', function () {
    $games = ['spin', 'capit', 'happy_jump', 'math_quiz', 'puzzle'];

    foreach ($games as $game) {
        $path = public_path("games/{$game}.html");

        expect(file_exists($path))->toBeTrue();

        $html = file_get_contents($path);

        expect($html)
            ->toContain('assets/game.js')
            ->toContain('EK.boot()')
            ->toContain("EK.play(\"{$game}\"");
    }
});

it('exposes the token bridge and the server-authoritative play endpoint', function () {
    $runtime = file_get_contents(public_path('games/assets/game.js'));

    // Bridge yang dipanggil WebView Android (addJavascriptInterface).
    expect($runtime)
        ->toContain('EkantinBridge')
        ->toContain('getToken')
        ->toContain('getApiBaseUrl')
        ->toContain('/games/')
        ->toContain('/play');

    // Token tidak boleh pernah ditulis ke URL halaman.
    expect($runtime)->not->toContain('?token=');
});

it('keeps voucher lookups in the html5 layer optional (no hardcoded reward table)', function () {
    $runtime = file_get_contents(public_path('games/assets/game.js'));
    $spin = file_get_contents(public_path('games/spin.html'));

    // Halaman spin hanya memetakan hasil server ke irisan roda — bukan
    // menentukan hadiah. Maka tidak boleh ada tabel probabilitas di klien.
    expect($runtime)->not->toContain('probability')
        ->and($spin)->not->toContain('probability')
        ->and($spin)->toContain('result.result');
});
