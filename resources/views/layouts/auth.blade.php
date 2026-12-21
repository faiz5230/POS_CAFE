<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') · {{ config('app.name') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @yield('css')
</head>
<body class="auth-page">
    <main class="auth-split">
        <section class="auth-hero">
            <div class="auth-brand"><span class="brand-mark"><i class="fas fa-mug-hot"></i></span>{{ config('app.name') }}</div>
            <div class="auth-hero-copy">
                <h1>Pesanan masuk, dapur bergerak, stok ikut berkurang.</h1>
                <p>Kasir, layar dapur, pesan dari meja lewat QR, dan stok bahan berdasarkan resep, dalam satu aplikasi.</p>
            </div>
            <ul class="auth-receipt" aria-label="Contoh struk">
                <li><span>2× Es Kopi Susu Gula Aren</span><b>36.000</b></li>
                <li><span>1× Tiramisu Classic</span><b>28.000</b></li>
                <li><span>1× Matcha Latte</span><b>25.000</b></li>
                <li class="total"><span>Total · Meja 4 · QRIS</span><b>Rp 89.000</b></li>
            </ul>
        </section>
        <section class="auth-form">
            <div class="auth-card">
                @yield('content')
            </div>
        </section>
    </main>
    @yield('js')
</body>
</html>
