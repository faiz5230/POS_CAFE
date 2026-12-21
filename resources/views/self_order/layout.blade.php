<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
@php
  // Pastikan $setting selalu ada di semua halaman self_order
  $setting = $setting ?? \App\Models\Setting::first();
@endphp
<title>@yield('title', 'Pesan Menu') — {{ $setting->shop_name ?? 'Cafe' }}</title>

{{-- CSRF --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- Bootstrap 4 (dipakai app ini) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
  :root {
    --brand: #1d1714;
    --brand-dark: #000000;
    --brand-light: #fdf0d8;
  }
  * { -webkit-tap-highlight-color: transparent; }
  body {
    font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background: #f6f5f1;
    padding-bottom: 80px;
  }
  .topbar {
    background: var(--brand);
    color: #fff;
    padding: 12px 16px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  }
  .topbar h5 { margin: 0; font-weight: 700; }
  .topbar small { opacity: 0.9; }

  .btn-brand {
    background: var(--brand); border-color: var(--brand); color: #fff;
    border-radius: 24px; padding: 10px 20px; font-weight: 600;
  }
  .btn-brand:hover { background: var(--brand-dark); border-color: var(--brand-dark); color: #fff; }
  .btn-outline-brand {
    color: var(--brand); border: 2px solid var(--brand); border-radius: 24px;
    padding: 8px 18px; font-weight: 600;
  }

  .menu-card {
    background: #fff; border-radius: 12px; margin-bottom: 12px; padding: 12px;
    display: flex; gap: 12px; cursor: pointer;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    transition: transform 0.1s;
  }
  .menu-card:active { transform: scale(0.98); }
  .menu-img {
    width: 80px; height: 80px; border-radius: 10px;
    object-fit: cover; flex-shrink: 0; background: #eee;
  }
  .menu-info { flex: 1; min-width: 0; }
  .menu-name { font-weight: 600; font-size: 15px; margin-bottom: 4px; }
  .menu-desc {
    font-size: 12px; color: #666; margin-bottom: 6px;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .menu-price { font-weight: 700; color: var(--brand); font-size: 15px; }
  .menu-badge {
    display: inline-block; font-size: 11px; background: var(--brand-light);
    color: var(--brand-dark); padding: 2px 8px; border-radius: 12px;
  }

  .cart-fab {
    position: fixed; bottom: 20px; left: 16px; right: 16px;
    background: var(--brand); color: #fff; border-radius: 12px;
    padding: 14px 20px; display: flex; justify-content: space-between;
    align-items: center; font-weight: 600; text-decoration: none;
    box-shadow: 0 4px 16px rgba(46,125,50,0.4); z-index: 99;
  }
  .cart-fab:hover { color: #fff; text-decoration: none; }
  .cart-badge {
    background: #fff; color: var(--brand); border-radius: 50%;
    width: 26px; height: 26px; display: inline-flex;
    align-items: center; justify-content: center; font-weight: 700;
    margin-right: 10px;
  }

  .alert { border-radius: 10px; }
  .category-pill {
    display: inline-block; padding: 6px 14px; margin: 4px;
    border-radius: 20px; background: #fff; color: #555;
    font-size: 13px; font-weight: 600; white-space: nowrap;
  }
  .category-pill.active { background: var(--brand); color: #fff; }

  .qty-btn {
    width: 36px; height: 36px; border-radius: 50%;
    border: 2px solid var(--brand); background: #fff; color: var(--brand);
    font-size: 18px; font-weight: 700; line-height: 1;
  }
  .qty-value { min-width: 40px; text-align: center; font-weight: 700; font-size: 18px; }
</style>
</head>
<body>
<div class="topbar">
  <div class="d-flex align-items-center">
    @if(Route::currentRouteName() !== 'self_order.menu')
      <a href="{{ route('self_order.menu', $table->qr_token) }}" class="text-white mr-3" style="font-size:22px;">
        <i class="fas fa-chevron-left"></i>
      </a>
    @endif
    <div>
      <h5>@yield('title', $setting->shop_name ?? 'Menu')</h5>
      <small><i class="fas fa-utensils mr-1"></i> {{ $table->name ?? 'Meja' }}</small>
    </div>
  </div>
</div>

<div class="container-fluid py-3" style="max-width: 600px;">
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
    </div>
  @endif

  @yield('content')
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
