<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AiChatController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\CheckNewOrdersController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\DemoLoginController;
use App\Http\Controllers\Api\KantinController;
use App\Http\Controllers\Api\KeyExchangeController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| E-Kantin API Routes
|--------------------------------------------------------------------------
| Consumed by the Android application.
| Local development: http://<your-ip>:8000/api
| Production deployments must use HTTPS.
|--------------------------------------------------------------------------
*/
// App Settings (public)
Route::get('/app-settings', [SettingController::class, 'index']);
// Auth Routes untuk Android (WAJIB ADA)
Route::post('/auth/send-otp', [AuthController::class, 'sendOtp'])->middleware('throttle:5,1');
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::get('/captcha', [CaptchaController::class, 'generate'])->middleware('throttle:30,1');
// Fase 6.2 login cepat akun demo (tanpa CAPTCHA). Otomatis 404 bila
// config('demo.enabled') = false. Hanya melayani email di domain demo.
Route::post('/demo/login', [DemoLoginController::class, 'login'])->middleware('throttle:30,1');
// E2EE Tahap 2.3: login boleh datang terenkripsi (DecryptE2ERequest) dan
// responsnya dienkripsi dengan public key user (EncryptE2EResponse).
// Request plaintext dari APK lama tetap diterima middleware hanya aktif
// kalau body berisi "encrypted_payload".
Route::post('/login', [ApiAuthController::class, 'login'])
    ->middleware(['throttle:10,1', 'e2ee.decrypt', 'e2ee.encrypt']);
Route::post('/auth/google', [ApiAuthController::class, 'loginWithGoogle'])->middleware('throttle:10,1');
// E2EE Tahap 1: Pertukaran Kunci
Route::get('/keys/server-public', [KeyExchangeController::class, 'serverPublicKey']);
Route::post('/keys/register', [KeyExchangeController::class, 'register'])->middleware('auth:sanctum');
Route::post('/logout', [ApiAuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/me', [ApiAuthController::class, 'me'])->middleware('auth:sanctum');
Route::put('/profile', [ApiAuthController::class, 'updateProfile'])->middleware('auth:sanctum');
Route::post('/change-password', [ApiAuthController::class, 'changePassword'])->middleware('auth:sanctum');
Route::post('/change-email', [ApiAuthController::class, 'changeEmail'])->middleware('auth:sanctum');
// @deprecated use /api/security/logout-all. Endpoint ini masih dipertahankan untuk APK lama.
Route::post('/logout-all', [ApiAuthController::class, 'logoutAll'])->middleware('auth:sanctum');

Route::get('/addresses', [AddressController::class, 'index'])->middleware('auth:sanctum');
Route::post('/addresses', [AddressController::class, 'store'])->middleware('auth:sanctum');
Route::put('/addresses/{id}', [AddressController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/addresses/{id}', [AddressController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/wallet', [WalletController::class, 'show'])->middleware('auth:sanctum');
Route::get('/wallet/history', [WalletController::class, 'history'])->middleware('auth:sanctum');
Route::post('/wallet/topup', [WalletController::class, 'topup'])
    ->middleware(['auth:sanctum', 'throttle:10,1', 'e2ee.decrypt', 'e2ee.encrypt']);

Route::post('/orders/{id}/refund', [RefundController::class, 'store'])->middleware(['auth:sanctum', 'throttle:10,1']);
Route::get('/orders/{id}/refund', [RefundController::class, 'show'])->middleware('auth:sanctum');

Route::get('/notifications/check', [NotificationController::class, 'check'])->middleware('auth:sanctum');
// Device Management / Manajemen Perangkat
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/security/sessions', [ApiAuthController::class, 'sessions']);
    Route::post('/security/logout-all', [ApiAuthController::class, 'revokeAllSessions']);
});
// Pusat Bantuan / Chatbot AI (Gemini)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/ai/chat', [AiChatController::class, 'chat'])->middleware('throttle:30,1');

// Fase 7 endpoint chatbot resmi (GeminiChatService + riwayat DB).
    Route::post('/chat', [ChatbotController::class, 'chat'])->middleware('throttle:20,1');
    Route::get('/chat/history', [ChatbotController::class, 'history'])->middleware('throttle:30,1');
});
// Admin Dashboard Polling
Route::get('/check-new-orders', [CheckNewOrdersController::class, 'index'])
    ->middleware(['auth:sanctum', 'throttle:60,1']);
// Kantin Routes (supports both singular /kantin and plural /kantins)
// @deprecated use /api/kantins (plural). Android pakai /kantins.
Route::get('/kantin', [KantinController::class, 'index']);
Route::get('/kantins', [KantinController::class, 'index']);
// @deprecated use /api/kantins/{id}
Route::get('/kantin/{id}', [KantinController::class, 'show']);
Route::get('/kantins/{id}', [KantinController::class, 'show']);
// @deprecated use /api/kantins/{id}/menus
Route::get('/kantin/{id}/menus', [KantinController::class, 'menusByKantin']);
Route::get('/kantins/{id}/menus', [KantinController::class, 'menusByKantin']);
// Menu Routes
// @deprecated use /api/menus
Route::get('/menu', [MenuController::class, 'index']);
Route::get('/menus', [MenuController::class, 'index']);
// Checkout / Order Routes
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware(['auth:sanctum', 'e2ee.decrypt', 'e2ee.encrypt']);
Route::post('/orders/pay-with-wallet', [CheckoutController::class, 'payWithWallet'])->middleware('auth:sanctum');
if (app()->environment(['local', 'testing'])) {
    Route::post('/orders/{id}/simulate-qris-payment', [CheckoutController::class, 'simulateQrisPayment']);
}
// @deprecated use /api/checkout (auth:sanctum). Endpoint ini masih dipakai CheckoutViewModel APK lama. Akan dihapus setelah Android migrasi.
Route::post('/pesan', [TransaksiController::class, 'store']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/riwayat', [TransaksiController::class, 'riwayatSaya']);

// Fase 16 KantinCoins Games Hub. RNG & peluang 100% di server.
    Route::get('/games/status', [\App\Http\Controllers\Api\GameController::class, 'status'])
        ->middleware('throttle:60,1');
    Route::post('/games/{gameType}/play', [\App\Http\Controllers\Api\GameController::class, 'play'])
        ->middleware('throttle:30,1');

// Fase 18 voucher & KantinCoins untuk potongan harga checkout.
    Route::get('/vouchers', [\App\Http\Controllers\Api\VoucherController::class, 'index'])
        ->middleware('throttle:60,1');
    Route::post('/vouchers/validate', [\App\Http\Controllers\Api\VoucherController::class, 'validateCode'])
        ->middleware('throttle:30,1');
});
// @deprecated use GET /api/riwayat instead. Akan dihapus setelah Android rilis dengan getMyRiwayat().
Route::get('/riwayat/{nama_pemesan}', [TransaksiController::class, 'riwayat'])->middleware('auth:sanctum');
Route::get('/orders/{id}', [OrderController::class, 'show'])
    ->middleware(['auth:sanctum', 'throttle:60,1']);
// Fase 5.4 dulu terbuka tanpa autentikasi; sekarang wajib token + otorisasi
// (siswa pemilik / kantin terkait / admin) di dalam controller.
Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])
    ->middleware(['auth:sanctum', 'throttle:60,1']);
// Audit Fase 8 konfirmasi & pengajuan batal hanya untuk pihak pesanan.
Route::post('/orders/{id}/confirm', [OrderController::class, 'confirm'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::post('/orders/{id}/cancel-request', [OrderController::class, 'cancelRequest'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
// Fase 12 hapus pesanan dari riwayat (SOFT DELETE, hanya status final).
Route::delete('/orders/{id}', [OrderController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
// Fase 4.3 Settlement & Refund (Escrow)
Route::post('/orders/{id}/complete', [OrderController::class, 'complete'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::post('/orders/{id}/cancel', [OrderController::class, 'cancelOrder'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
// Fase 5.1 siswa tidak mengambil pesanan yang sudah siap.
Route::post('/orders/{id}/no-show', [OrderController::class, 'noShow'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::post('/orders/{id}/midtrans-token', [OrderController::class, 'midtransToken'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::get('/orders/{id}/messages', [ChatController::class, 'index'])
    ->middleware('auth:sanctum');
Route::post('/orders/{id}/messages', [ChatController::class, 'store'])
    ->middleware(['auth:sanctum', 'e2ee.decrypt', 'e2ee.encrypt']);
// Feedback Routes untuk Android
Route::post('/feedback', [\App\Http\Controllers\Api\FeedbackController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:20,1']);
// Fase 8 Verifikasi Wajah (Liveness Detection).
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/verify-face', [\App\Http\Controllers\Api\FaceVerificationController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::get('/verify-face/status', [\App\Http\Controllers\Api\FaceVerificationController::class, 'status']);
});
Route::get('/feedback/kantin/{id}', [\App\Http\Controllers\Api\FeedbackController::class, 'getByKantin']);
Route::get('/feedback/check/{transaksi_id}', [\App\Http\Controllers\Api\FeedbackController::class, 'check'])
    ->middleware(['auth:sanctum', 'throttle:60,1']);
// Midtrans Webhook (Payment Notification URL)
Route::post('/midtrans/notification', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle']);
// Alias kompatibilitas (nama/URL lama di dashboard Midtrans)
Route::post('/midtrans/callback', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle']);
Route::post('/midtrans/webhook', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle']);
