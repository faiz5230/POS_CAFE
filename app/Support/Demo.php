<?php

namespace App\Support;

/** Akun & aturan untuk mode demo publik (DEMO_MODE=true). */
class Demo
{
    public const PASSWORD = 'demo1234';

    public const ACCOUNTS = [
        ['email' => 'admin@kafe.test',   'label' => 'Pemilik / Admin',  'note' => 'Dashboard, menu, stok, laporan, tutup kasir', 'icon' => 'fa-crown'],
        ['email' => 'kasir@kafe.test',   'label' => 'Kasir',            'note' => 'Terima pesanan & pembayaran, meja aktif',      'icon' => 'fa-cash-register'],
        ['email' => 'barista@kafe.test', 'label' => 'Barista',          'note' => 'Layar dapur khusus minuman kopi',              'icon' => 'fa-mug-hot'],
        ['email' => 'dapur@kafe.test',   'label' => 'Dapur makanan',    'note' => 'Layar dapur khusus makanan',                   'icon' => 'fa-fire-burner'],
    ];

    public static function on(): bool
    {
        return (bool) config('app.demo');
    }

    public static function isDemoAccount(?string $email): bool
    {
        return in_array($email, array_column(self::ACCOUNTS, 'email'), true);
    }
}
