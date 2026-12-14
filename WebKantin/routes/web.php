<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\KantinController;
use App\Http\Controllers\KantinDashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\StrikeController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Public route: redirect to login
Route::get('/', function () {
    return redirect()->route('login');
});

// Protected routes (require authentication)
Route::middleware(['auth'])->group(function () {
    // Dashboard with real-time analytics data
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/analytics', [DashboardController::class, 'analytics'])->name('dashboard.analytics');

    // Kantin Management — Fase 4.3: hanya admin platform yang boleh mengatur
    // komisi, SLA, dan status buka/tutup kantin.
    Route::middleware('admin.only')->group(function () {
        Route::resource('kantins', KantinController::class);
        Route::patch('/kantins/{id}/toggle-open', [KantinController::class, 'toggleOpen'])->name('kantins.toggleOpen');

        // Fase 5.3 — daftar & penghapusan strike (sanksi).
        Route::get('/admin/strikes', [StrikeController::class, 'index'])->name('admin.strikes.index');
        Route::delete('/admin/strikes/{id}', [StrikeController::class, 'destroy'])->name('admin.strikes.destroy');

        // Fase 6.1 — manajemen akun (super admin).
        Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
        Route::get('/admin/users/create', [UserManagementController::class, 'create'])->name('admin.users.create');
        Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{user}/edit', [UserManagementController::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
        Route::patch('/admin/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('admin.users.toggleActive');
        Route::delete('/admin/users/{user}', [UserManagementController::class, 'destroy'])->name('admin.users.destroy');

        // Fase 6.3 — Traffic Simulator (demo presentasi).
        Route::get('/admin/simulator', [SimulatorController::class, 'index'])->name('admin.simulator.index');
        Route::post('/admin/simulator/rush-hour', [SimulatorController::class, 'rushHour'])->name('admin.simulator.rushHour');
        Route::post('/admin/simulator/clear', [SimulatorController::class, 'clear'])->name('admin.simulator.clear');

        // Fase 12 — Maintenance / pembersihan berkas yatim (super admin).
        Route::get('/admin/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'index'])
            ->name('admin.maintenance.index');
        Route::post('/admin/maintenance/cleanup', [\App\Http\Controllers\MaintenanceController::class, 'run'])
            ->name('admin.maintenance.run');
    });

    // Fase 5.3 — papan kerja kantin (Web Kantin).
    Route::get('/kantin/orders', [KantinDashboardController::class, 'index'])->name('kantin.dashboard');
    // Fase 6.3 — feed ringan untuk auto-refresh 5 detik.
    Route::get('/kantin/orders/feed', [KantinDashboardController::class, 'feed'])->name('kantin.orders.feed');
    Route::post('/kantin/orders/{id}/accept', [KantinDashboardController::class, 'accept'])->name('kantin.orders.accept');
    Route::post('/kantin/orders/{id}/ready', [KantinDashboardController::class, 'ready'])->name('kantin.orders.ready');
    Route::post('/kantin/orders/{id}/complete', [KantinDashboardController::class, 'complete'])->name('kantin.orders.complete');

    // Menu Management
    Route::resource('menus', MenuController::class);

    // Transaksi (Order) Management
    Route::resource('transaksis', TransaksiController::class);
    Route::patch('/transaksis/{id}/status', [TransaksiController::class, 'updateStatus'])->name('transaksis.updateStatus');
    Route::post('/transaksis/{id}/verify-payment', [TransaksiController::class, 'verifyPayment'])->name('transaksis.verifyPayment');
    Route::patch('/transaksis/{id}/enterprise-status', [TransaksiController::class, 'updateStatusEnterprise'])->name('transaksis.enterpriseStatus');
    Route::patch('/transaksis/{id}/admin-reply', [TransaksiController::class, 'updateAdminReply'])->name('transaksis.adminReply');
    Route::post('/transaksis/{id}/cancel-approve', [TransaksiController::class, 'approveCancel'])->name('transaksis.cancelApprove');
    Route::post('/transaksis/{id}/cancel-reject', [TransaksiController::class, 'rejectCancel'])->name('transaksis.cancelReject');
    Route::get('/transaksis/{id}/messages', [ChatController::class, 'index'])->name('transaksis.messages.index');
    Route::post('/transaksis/{id}/messages', [ChatController::class, 'store'])->name('transaksis.messages.store');

    // Feedback Management
    Route::resource('feedbacks', FeedbackController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::get('/feedbacks/latest-count', [FeedbackController::class, 'latestCount'])->name('feedbacks.latestCount');
    Route::patch('/feedbacks/{id}/toggle-approve', [FeedbackController::class, 'toggleApprove'])->name('feedbacks.toggleApprove');

    // Refund Management
    Route::get('/admin/refunds', [RefundController::class, 'index'])->name('admin.refunds.index');
    Route::get('/admin/refunds/{id}', [RefundController::class, 'show'])->name('admin.refunds.show');
    Route::post('/admin/refunds/{id}/approve', [RefundController::class, 'approve'])->name('admin.refunds.approve');
    Route::post('/admin/refunds/{id}/reject', [RefundController::class, 'reject'])->name('admin.refunds.reject');
    Route::delete('/admin/refunds/{id}', [RefundController::class, 'destroy'])->name('admin.refunds.destroy');

    // Profile Management
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    // Fase 7 — ubah password dengan verifikasi password lama (admin & kantin).
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::match(['patch', 'put'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::match(['patch', 'put'], '/profile/update', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
