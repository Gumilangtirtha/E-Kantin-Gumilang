<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Strike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Fase 5.3 — Panel admin: daftar & penghapusan strike.
 *
 * Admin dapat "memaafkan" pelanggaran dengan menghapus strike. Bila jumlah
 * strike aktif turun di bawah batas, akun otomatis aktif kembali karena
 * pembekuan dihitung ulang dari Strike::isBanned().
 */
class StrikeController extends Controller
{
    public function index(Request $request): View
    {
        $role = strtolower(trim((string) $request->query('role', '')));
        $role = in_array($role, [Strike::ROLE_SISWA, Strike::ROLE_KANTIN], true) ? $role : null;

        $strikes = Strike::query()
            ->with('user')
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('strikes.index', [
            'strikes' => $strikes,
            'role' => $role,
            'activeCount' => Strike::query()->active()->count(),
            'limit' => Strike::limit(),
            'ttlDays' => (int) config('finance.strike_ttl_days', 30),
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $strike = Strike::with('user')->findOrFail($id);
        $name = $strike->user?->name ?? ('user #'.$strike->user_id);
        $role = $strike->role;

        $strike->delete();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action_description' => "Menghapus strike {$role} milik '{$name}'",
            'action_type' => 'delete',
        ]);

        return back()->with('success', "Strike untuk {$name} dihapus.");
    }
}
