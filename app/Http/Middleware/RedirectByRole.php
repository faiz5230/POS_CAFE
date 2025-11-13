<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectByRole
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && $request->path() === 'admin') {
            $user = auth()->user();
            if (method_exists($user, 'defaultRoute')) {
                $defaultUrl = $user->defaultRoute();
                if ($defaultUrl !== url()->current() && !str_ends_with($defaultUrl, '/admin')) {
                    return redirect($defaultUrl);
                }
            }
        }
        return $next($request);
    }
}
