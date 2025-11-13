<?php
/*
================================================================================
  LOGIN REDIRECT PATCH
================================================================================
  File ini BUKAN untuk di-copy langsung. Ini referensi untuk memodifikasi
  app/Http/Controllers/Auth/LoginController.php supaya setelah login,
  user di-redirect ke halaman yang sesuai dengan rolenya.
================================================================================

LANGKAH 1 — Edit app/Http/Controllers/Auth/LoginController.php

Cari atau tambahkan method authenticated() / redirectPath() seperti berikut:
*/

protected function authenticated(\Illuminate\Http\Request $request, $user)
{
    // Cek user aktif
    if (isset($user->is_active) && !$user->is_active) {
        auth()->logout();
        return redirect()->route('login')
            ->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);
    }

    // Redirect berdasarkan role
    if (method_exists($user, 'defaultRoute')) {
        return redirect()->to($user->defaultRoute());
    }

    return redirect()->intended($this->redirectTo ?? '/admin');
}


/*
================================================================================
  ATAU — kalau Laravel 11+ (yang pakai Fortify/Breeze/tanpa LoginController)
================================================================================
  Kalau tidak ada LoginController, buat middleware atau gunakan event listener.

  Cara termudah: override redirect di app/Http/Controllers/Auth/LoginController.php
  atau app/Providers/AppServiceProvider.php:
*/

// Di AppServiceProvider::boot():
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;

Event::listen(Login::class, function ($event) {
    $user = $event->user;

    if (isset($user->is_active) && !$user->is_active) {
        auth()->logout();
        session()->flash('error', 'Akun dinonaktifkan.');
        return;
    }
});

// Dan di RouteServiceProvider atau custom Middleware "RedirectIfAuthenticated":
// Override ->redirect() supaya pakai $user->defaultRoute()
