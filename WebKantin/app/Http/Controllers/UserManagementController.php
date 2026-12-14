<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kantin;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Fase 6.1 — Super Admin: manajemen akun (siswa / kantin / admin).
 *
 * Akses dibatasi middleware `admin.only` (hanya `finance.admin_email`).
 *
 * Aturan penting:
 *   • Email wajib unik dan formatnya valid.
 *   • Peran `kantin` wajib memilih satu kantin yang belum punya pemilik.
 *   • Dompet dibuat otomatis oleh UserObserver saat user baru dibuat.
 *   • Akun tidak dihapus permanen bila punya riwayat transaksi — gunakan
 *     Suspend (`is_active = false`) agar jejak keuangan tetap utuh.
 *   • Admin tidak dapat menonaktifkan atau menghapus akunnya sendiri.
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = strtolower(trim((string) $request->query('role', '')));
        $role = in_array($role, User::ROLES, true) ? $role : null;

        $users = User::query()
            ->with(['wallet', 'kantin'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'roleCounts' => User::query()
                ->selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'availableKantins' => $this->availableKantins(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_active' => true,
                'password' => $validated['password'],
            ]);

            $this->syncKantinAttachment($user, $validated['kantin_id'] ?? null);

            $this->log('create', $user, "Membuat akun {$validated['role']} '{$user->name}' ({$user->email})");

            return $user;
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil dibuat dengan peran {$user->role}.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user->load(['wallet', 'kantin']),
            'availableKantins' => $this->availableKantins($user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);

        DB::transaction(function () use ($user, $validated) {
            $peranLama = $user->role;

            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];

            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            $user->update($attributes);

            $this->syncKantinAttachment($user, $validated['kantin_id'] ?? null);

            // Dompet mengikuti peran agar settlement tidak salah tujuan.
            $user->wallet()->update(['role' => $this->walletRoleFor($validated['role'])]);

            $this->log('update', $user, "Memperbarui akun '{$user->name}' ({$peranLama} → {$user->role})");
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    /** Suspend / aktifkan kembali akun. */
    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->isPlatformAdmin()) {
            return back()->with('error', 'Akun admin platform tidak dapat dinonaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        // Akun yang disuspend tidak boleh tetap memakai token/sesi lama.
        if (! $user->is_active) {
            $user->tokens()->delete();

            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $this->log(
            'update',
            $user,
            ($user->is_active ? 'Mengaktifkan kembali' : 'Menonaktifkan (suspend)')." akun '{$user->name}' ({$user->email})"
        );

        return back()->with(
            'success',
            $user->is_active
                ? "Akun {$user->name} diaktifkan kembali."
                : "Akun {$user->name} disuspend dan tidak dapat login."
        );
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isPlatformAdmin()) {
            return back()->with('error', 'Akun admin platform tidak dapat dihapus.');
        }

        // Riwayat uang tidak boleh hilang: arahkan ke Suspend.
        $punyaRiwayat = Transaksi::where('user_id', $user->id)->exists()
            || ($user->wallet && (
                (float) $user->wallet->available_balance !== 0.0
                || (float) $user->wallet->pending_balance !== 0.0
            ));

        if ($punyaRiwayat) {
            return back()->with(
                'error',
                'Akun ini punya riwayat transaksi atau saldo. Gunakan tombol Suspend agar jejak keuangan tetap utuh.'
            );
        }

        DB::transaction(function () use ($user) {
            $nama = $user->name;
            $email = $user->email;

            // Lepaskan kantin agar bisa dipakai akun lain.
            Kantin::where('user_id', $user->id)->update(['user_id' => null]);

            $user->delete();

            $this->log('delete', null, "Menghapus akun '{$nama}' ({$email})");
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun berhasil dihapus.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // Helper
    // ─────────────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $isUpdate = $user !== null;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => [
                $isUpdate ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'kantin_id' => [
                Rule::requiredIf($request->input('role') === User::ROLE_KANTIN),
                'nullable',
                'integer',
                // Hanya kantin tanpa pemilik, atau kantin milik user ini sendiri.
                Rule::exists('kantins', 'id')->where(function ($query) use ($user) {
                    $query->whereNull('user_id');

                    if ($user) {
                        $query->orWhere('user_id', $user->id);
                    }
                }),
            ],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'email.email' => 'Format email tidak valid.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'kantin_id.required' => 'Pilih kantin untuk peran kantin.',
            'kantin_id.exists' => 'Kantin tersebut sudah dikelola akun lain.',
        ]);
    }

    /** Kantin yang boleh dipilih: yang belum punya pemilik (+ milik user ini saat edit). */
    private function availableKantins(?User $user = null)
    {
        return Kantin::query()
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id');

                if ($user) {
                    $query->orWhere('user_id', $user->id);
                }
            })
            ->orderBy('nama')
            ->get();
    }

    /** Pasang/lepas kantin sesuai peran yang dipilih. */
    private function syncKantinAttachment(User $user, ?int $kantinId): void
    {
        $current = Kantin::where('user_id', $user->id)->first();

        if ($user->role !== User::ROLE_KANTIN || ! $kantinId) {
            // Bukan peran kantin → lepaskan tautan lama bila ada.
            if ($current) {
                $current->update(['user_id' => null]);
            }

            return;
        }

        if ($current && (int) $current->id === (int) $kantinId) {
            return;
        }

        if ($current) {
            $current->update(['user_id' => null]);
        }

        $kantin = Kantin::whereKey($kantinId)->lockForUpdate()->first();

        if (! $kantin) {
            throw new \RuntimeException('Kantin yang dipilih tidak ditemukan.');
        }

        if ($kantin->user_id && (int) $kantin->user_id !== (int) $user->id) {
            throw new \RuntimeException('Kantin tersebut sudah dikelola akun lain.');
        }

        $kantin->update(['user_id' => $user->id]);
    }

    private function walletRoleFor(string $role): string
    {
        return match (strtolower($role)) {
            User::ROLE_KANTIN => Wallet::ROLE_KANTIN,
            User::ROLE_ADMIN => Wallet::ROLE_ADMIN,
            default => Wallet::ROLE_SISWA,
        };
    }

    /** Audit trail — memakai tabel activity_logs yang sudah dipakai fitur lain. */
    private function log(string $type, ?User $subject, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action_type' => $type,
            'action_description' => $description.($subject ? " [user_id={$subject->id}]" : ''),
        ]);
    }
}
