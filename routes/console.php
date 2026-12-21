<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

// Demo: pesanan meja yang belum dibayar dibuat "baru masuk" lagi agar layar dapur terasa hidup.
Artisan::command('demo:segarkan', function () {
    if (! config('app.demo')) { $this->error('Hanya untuk DEMO_MODE=true'); return 1; }
    $live = \App\Models\Order::whereNull('paid_at')->where('created_at', '<', now()->subMinutes(45))->orderBy('id')->get();
    foreach ($live as $i => $o) {
        $at = now()->subMinutes(3 + $i * 6);
        $o->timestamps = false;
        $o->forceFill(['created_at' => $at, 'updated_at' => $at,
            'kitchen_started_at' => $o->kitchen_started_at ? $at->copy()->addMinute() : null,
            'kitchen_ready_at' => $o->kitchen_ready_at ? $at->copy()->addMinutes(2) : null])->save();
        \Illuminate\Support\Facades\DB::table('order_items')->where('order_id', $o->id)->whereNull('served_at')->update(['created_at' => $at, 'updated_at' => $at]);
    }
    $this->info($live->count() . ' pesanan disegarkan');
})->purpose('Demo: segarkan waktu pesanan aktif');
