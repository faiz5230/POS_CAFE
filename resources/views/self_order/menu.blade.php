@extends('self_order.layout')
@section('title', $setting->shop_name ?? 'Menu')

@section('content')

@php
    $hasActiveOrders = \App\Models\Order::where('table_id', $table->id ?? 0)
        ->where('order_type', 'self_order')
        ->whereNull('paid_at')
        ->whereDate('created_at', today())
        ->exists();
@endphp

@if($hasActiveOrders)
    <a href="{{ route('self_order.tracking', $table->qr_token) }}"
       style="background: linear-gradient(135deg, #1976D2, #42a5f5); color:#fff; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; display: flex; align-items: center; gap: 12px; text-decoration: none; box-shadow: 0 3px 10px rgba(25, 118, 210, 0.25);">
        <div style="font-size: 28px; background: rgba(255,255,255,0.2); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            📋
        </div>
        <div style="flex-grow: 1;">
            <div style="font-size: 15px; font-weight: 700; margin-bottom: 2px; color: #fff;">
                Lihat Status Pesanan
            </div>
            <div style="font-size: 12px; opacity: 0.9; color: #fff;">
                Cek progress pesanan Anda di meja ini
            </div>
        </div>
        <div style="font-size: 20px; opacity: 0.8; color: #fff;">→</div>
    </a>
@endif





<style>
  body { background: #F5F7FA !important; }
  .container, .main-content { max-width: 600px; margin: 0 auto; padding: 12px; }

  .welcome-card {
    background: linear-gradient(135deg, #2E7D32, #1B5E20);
    color: #fff;
    padding: 16px 18px;
    border-radius: 14px;
    margin-bottom: 14px;
  }
  .welcome-card h4 {
    margin: 0 0 2px 0; font-size: 16px; font-weight: 700;
  }
  .welcome-card p { margin: 0; font-size: 13px; opacity: 0.9; }

  .search-box {
    background: #fff;
    border-radius: 12px;
    padding: 10px 16px;
    margin-bottom: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    display: flex; align-items: center; gap: 10px;
  }
  .search-box input {
    border: none; outline: none; flex: 1;
    font-size: 14px; background: transparent; width: 100%;
  }

  .cat-card {
    background: #fff;
    border-radius: 14px;
    margin-bottom: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
  }

  .cat-header {
    padding: 16px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    user-select: none;
  }
  .cat-header-left { display: flex; align-items: center; gap: 10px; }
  .cat-title {
    font-size: 15px; font-weight: 700; color: #222; margin: 0;
  }
  .cat-count {
    font-size: 11px; color: #666;
    background: #f0f2f5; padding: 2px 8px; border-radius: 10px;
  }
  .cat-chevron {
    color: #2E7D32;
    font-size: 22px;
    font-weight: bold;
    line-height: 1;
    transition: transform 0.2s;
  }
  .cat-card.expanded .cat-chevron { transform: rotate(90deg); }
  .cat-card:not(.expanded) .cat-body { display: none; }

  .cat-body { padding: 4px 12px 18px 12px; }

  .product-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
  }

  .product-item {
    text-decoration: none !important;
    color: inherit;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 4px 2px;
  }
  .product-item:active { transform: scale(0.95); }

  .product-icon-wrap {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: #E8F5E9;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-bottom: 6px;
    position: relative;
  }
  .product-icon-wrap img {
    width: 100%; height: 100%; object-fit: cover;
  }
  .product-icon-wrap .emoji-fallback { font-size: 24px; }

  .product-name {
    font-size: 11px; font-weight: 500; color: #333;
    line-height: 1.25; margin-bottom: 2px;
    display: -webkit-box; -webkit-line-clamp: 2;
    -webkit-box-orient: vertical; overflow: hidden;
    min-height: 28px; width: 100%;
  }
  .product-price {
    font-size: 11px; font-weight: 700; color: #2E7D32;
  }

  .stock-dot {
    position: absolute; top: 0; right: 0;
    width: 10px; height: 10px;
    background: #FF5252; border-radius: 50%;
    border: 2px solid #fff;
  }

  .empty-state {
    text-align: center; padding: 40px 20px; color: #888;
  }

  .cart-fab {
    position: fixed; bottom: 16px; left: 12px; right: 12px;
    max-width: 576px; margin: 0 auto;
    background: #2E7D32; color: #fff;
    padding: 14px 20px; border-radius: 12px;
    display: flex; align-items: center; justify-content: space-between;
    text-decoration: none !important;
    box-shadow: 0 4px 12px rgba(46,125,50,0.3);
    font-weight: 600; z-index: 100;
  }
  .cart-fab:hover { color: #fff; }
  .cart-badge {
    background: rgba(255,255,255,0.25);
    padding: 2px 10px; border-radius: 10px;
    font-size: 13px; margin-right: 8px;
  }

  .cat-coffee  .product-icon-wrap { background: #EFEBE9; }
  .cat-drink   .product-icon-wrap { background: #FFF3E0; }
  .cat-food    .product-icon-wrap { background: #FFEBEE; }
  .cat-dessert .product-icon-wrap { background: #FCE4EC; }
  .cat-snack   .product-icon-wrap { background: #FFF8E1; }
  .cat-other   .product-icon-wrap { background: #F5F5F5; }
</style>

<div class="main-content">

  <div class="welcome-card">
    <h4>👋 Selamat datang!</h4>
    <p>Anda memesan dari <strong>{{ $table->name }}</strong></p>
  </div>

  <div class="search-box">
    <span>🔍</span>
    <input type="text" id="search" placeholder="Cari menu...">
  </div>

  @php $totalItems = $categories->sum(fn($c) => $c->products->count()) + $uncategorized->count(); @endphp

  @if($totalItems === 0)
    <div class="empty-state">
      <div style="font-size:48px; margin-bottom:10px;">🍽️</div>
      <p>Belum ada menu tersedia.</p>
    </div>
  @endif

  @foreach($categories as $cat)
    <div class="cat-card cat-{{ $cat->slug }}" data-category="{{ $cat->slug }}">
      <div class="cat-header" onclick="toggleCat(this)">
        <div class="cat-header-left">
          <h5 class="cat-title">{{ $cat->icon }} {{ $cat->name }}</h5>
          <span class="cat-count">{{ $cat->products->count() }}</span>
        </div>
        <span class="cat-chevron">›</span>
      </div>

      <div class="cat-body">
        <div class="product-grid">
          @foreach($cat->products as $product)
            <a href="{{ route('self_order.product', [$table->qr_token, $product->id]) }}"
               class="product-item" data-name="{{ strtolower($product->name) }}">
              <div class="product-icon-wrap">
                @if($product->image)
                  <img src="{{ asset('storage/' . $product->image) }}" alt="">
                @else
                  <span class="emoji-fallback">{{ $cat->icon ?: '🍽️' }}</span>
                @endif
                @if($product->quantity <= 5)
                  <span class="stock-dot"></span>
                @endif
              </div>
              <div class="product-name">{{ $product->name }}</div>
              <div class="product-price">{{ number_format($product->price / 1000, 0) }}K</div>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  @endforeach

  @if($uncategorized->isNotEmpty())
    <div class="cat-card cat-other" data-category="other">
      <div class="cat-header" onclick="toggleCat(this)">
        <div class="cat-header-left">
          <h5 class="cat-title">📦 Lainnya</h5>
          <span class="cat-count">{{ $uncategorized->count() }}</span>
        </div>
        <span class="cat-chevron">›</span>
      </div>
      <div class="cat-body">
        <div class="product-grid">
          @foreach($uncategorized as $product)
            <a href="{{ route('self_order.product', [$table->qr_token, $product->id]) }}"
               class="product-item" data-name="{{ strtolower($product->name) }}">
              <div class="product-icon-wrap">
                @if($product->image)
                  <img src="{{ asset('storage/' . $product->image) }}" alt="">
                @else
                  <span class="emoji-fallback">📦</span>
                @endif
              </div>
              <div class="product-name">{{ $product->name }}</div>
              <div class="product-price">{{ number_format($product->price / 1000, 0) }}K</div>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  @endif

  <div id="no-results" class="empty-state" style="display:none;">
    <div style="font-size:40px; margin-bottom:10px;">🔍</div>
    <p>Menu tidak ditemukan</p>
  </div>

  @if($cartCount > 0)
    <a href="{{ route('self_order.cart', $table->qr_token) }}" class="cart-fab">
      <span><span class="cart-badge">{{ $cartCount }}</span>Lihat Keranjang</span>
      <span>→</span>
    </a>
  @endif

</div>

<script>
function toggleCat(header) {
  const card = header.parentElement;
  const was = card.classList.contains('expanded');
  document.querySelectorAll('.cat-card').forEach(c => c.classList.remove('expanded'));
  if (!was) {
    card.classList.add('expanded');
    setTimeout(() => card.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
  }
}

(function() {
  const search = document.getElementById('search');
  const noResults = document.getElementById('no-results');
  if (!search) return;

  search.addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    let visible = 0;
    document.querySelectorAll('.product-item').forEach(item => {
      const match = !q || (item.dataset.name || '').includes(q);
      item.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    document.querySelectorAll('.cat-card').forEach(card => {
      const hasVisible = Array.from(card.querySelectorAll('.product-item'))
        .some(i => i.style.display !== 'none');
      if (q) {
        card.style.display = hasVisible ? '' : 'none';
        if (hasVisible) card.classList.add('expanded');
      } else {
        card.style.display = '';
        card.classList.remove('expanded');
      }
    });
    noResults.style.display = (q && visible === 0) ? '' : 'none';
  });
})();
</script>

@endsection
