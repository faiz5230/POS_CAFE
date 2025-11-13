@extends('self_order.layout')
@section('title', $setting->shop_name ?? 'Menu')

@section('content')

<div class="mb-3 text-center">
  <h4 class="mb-1">Selamat datang!</h4>
  <p class="text-muted mb-0" style="font-size:14px;">
    Anda sedang memesan dari <strong>{{ $table->name }}</strong>. Silakan pilih menu favorit Anda.
  </p>
</div>

{{-- Search --}}
<div class="mb-3">
  <input type="text" id="search" class="form-control" placeholder="Cari menu..." style="border-radius:24px; padding:12px 20px;">
</div>

{{-- Menu items --}}
<div id="menu-list">
  @forelse($products as $product)
    <a href="{{ route('self_order.product', [$table->qr_token, $product->id]) }}" class="text-dark" style="text-decoration:none;">
      <div class="menu-card" data-name="{{ strtolower($product->name) }}">
        @if($product->image)
          <img src="{{ asset('storage/' . $product->image) }}" alt="" class="menu-img">
        @else
          <div class="menu-img d-flex align-items-center justify-content-center" style="color:#bbb;">
            <i class="fas fa-utensils fa-2x"></i>
          </div>
        @endif

        <div class="menu-info">
          <div class="menu-name">{{ $product->name }}</div>
          @if($product->description)
            <div class="menu-desc">{{ $product->description }}</div>
          @endif
          <div class="d-flex align-items-center justify-content-between mt-1">
            <div class="menu-price">
              Rp {{ number_format($product->price, 0, ',', '.') }}
            </div>
            @if($product->quantity <= 5)
              <span class="menu-badge" style="background:#ffebee; color:#c62828;">
                Stok sisa {{ $product->quantity }}
              </span>
            @endif
          </div>
        </div>
      </div>
    </a>
  @empty
    <div class="text-center text-muted py-5">
      <i class="fas fa-utensils fa-3x mb-3" style="opacity:0.3;"></i>
      <p>Belum ada menu tersedia.</p>
    </div>
  @endforelse
</div>

{{-- Floating cart button --}}
@if($cartCount > 0)
  <a href="{{ route('self_order.cart', $table->qr_token) }}" class="cart-fab">
    <span>
      <span class="cart-badge">{{ $cartCount }}</span>
      Lihat Keranjang
    </span>
    <span><i class="fas fa-arrow-right"></i></span>
  </a>
@endif

@push('scripts')
<script>
  // Simple search filter
  document.getElementById('search').addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    document.querySelectorAll('#menu-list .menu-card').forEach(card => {
      const name = card.dataset.name;
      card.parentElement.style.display = !q || name.includes(q) ? '' : 'none';
    });
  });
</script>
@endpush

@endsection
