<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses ke panel pengaturan kantin hanya untuk admin platform.
 *
 * Admin ditentukan oleh config `finance.admin_email`
 * (default: tirthaperdana@gmail.com). Akun lain akan mendapat 403, meskipun
 * sudah login — sehingga pengelola kantin tidak bisa mengubah komisi sendiri.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        if (! $user || $adminEmail === '' || strtolower(trim((string) $user->email)) !== $adminEmail) {
            abort(403, 'Halaman ini hanya dapat diakses oleh admin platform.');
        }

        return $next($request);
    }
}
