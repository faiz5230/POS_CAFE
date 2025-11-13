<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Middleware untuk cek apakah user punya role tertentu.
     *
     * Contoh penggunaan di routes:
     *   Route::middleware('role:admin')->group(...);
     *   Route::middleware('role:admin,kasir')->group(...);
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Admin selalu lolos
        if ($user->isAdmin()) {
            return $next($request);
        }

        // Cek role
        if (!$user->hasRole($roles)) {
            abort(403, 'Akses ditolak. Role Anda tidak diizinkan mengakses halaman ini.');
        }

        // Cek user aktif
        if (!$user->is_active) {
            auth()->logout();
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin.']);
        }

        return $next($request);
    }
}
