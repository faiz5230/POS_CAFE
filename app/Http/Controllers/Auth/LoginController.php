<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Default redirect path (fallback).
     */
    protected $redirectTo = '/admin';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Override: tentukan redirect path BERDASARKAN role user yang baru login.
     * Method ini dipanggil oleh trait AuthenticatesUsers setelah login sukses.
     */
    public function redirectTo()
    {
        $user = auth()->user();

        if (!$user) {
            return '/admin';
        }

        // Cek user aktif
        if (isset($user->is_active) && !$user->is_active) {
            auth()->logout();
            return route('login');
        }

        // Pakai defaultRoute() dari User model
        if (method_exists($user, 'defaultRoute')) {
            return $user->defaultRoute();
        }

        return '/admin';
    }
}
