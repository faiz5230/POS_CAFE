<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;

/**
 * Mode demo: cegah aksi yang bisa mengunci pengunjung lain.
 * Akun demo tidak bisa diubah sandinya, dinonaktifkan, atau dihapus; reset sandi via email dimatikan.
 */
class DemoGuard
{
    public function handle(Request $request, Closure $next)
    {
        if (! Demo::on() || $request->isMethodSafe()) {
            return $next($request);
        }
        $name = $request->route()?->getName() ?? '';

        if (str_starts_with($name, 'password.')) {
            return $this->deny($request, 'Reset kata sandi dinonaktifkan di versi demo.');
        }
        if (in_array($name, ['users.update', 'users.destroy', 'users.toggle-active'], true)) {
            $user = $request->route('user');
            $user = $user instanceof User ? $user : User::find($user);
            if ($user && Demo::isDemoAccount($user->email)) {
                if ($name === 'users.update' && ! $request->filled('password') && $request->input('email', $user->email) === $user->email && $request->boolean('is_active', true) && (int) $request->input('role_id', $user->role_id) === (int) $user->role_id) {
                    return $next($request); // ubah nama saja boleh
                }
                return $this->deny($request, 'Akun demo tidak bisa diubah sandinya, dinonaktifkan, atau dihapus.');
            }
        }

        return $next($request);
    }

    private function deny(Request $request, string $msg)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $msg], 403)
            : back()->with('error', $msg)->withErrors(['demo' => $msg]);
    }
}
