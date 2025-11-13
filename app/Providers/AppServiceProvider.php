<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Auto-redirect setelah login berdasarkan role
        Event::listen(Login::class, function ($event) {
            $user = $event->user;

            // Cek user aktif
            if (isset($user->is_active) && !$user->is_active) {
                auth()->logout();
                redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda dinonaktifkan.'])
                    ->send();
                exit;
            }
        });

        Schema::defaultStringLength(191);

        if (! $this->app->runningInConsole()) {
            // 'key' => 'value'
            $settings = Setting::all('key', 'value')
                ->keyBy('key')
                ->transform(fn($setting) => $setting->value)
                ->toArray();
            config([
               'settings' => $settings
            ]);

            config(['app.name' => config('settings.app_name')]);
        }

        Paginator::useBootstrap();
       // Auto-deduct stok saat order item created
       \App\Models\OrderItem::observe(\App\Observers\OrderItemObserver::class);
    }
}
