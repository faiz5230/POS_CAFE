<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Cek permission granular.
     *
     * Contoh:
     *   Route::middleware('permission:products.create')->...
     *   Route::middleware('permission:orders.view,orders.create')->...  (OR)
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Admin lolos
        if ($user->isAdmin()) {
            return $next($request);
        }

        // Cek minimal satu permission match (OR)
        foreach ($permissions as $perm) {
            if ($user->hasPermission($perm)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}
