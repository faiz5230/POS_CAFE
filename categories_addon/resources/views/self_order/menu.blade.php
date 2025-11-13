@extends('self_order.layout')
@section('title', $setting->shop_name ?? 'Menu')

@push('styles')
<style>
  .category-nav {
    position: sticky;
    top: 60px;
    z-index: 50;
    background: #f5f5f5;
    padding: 12px 0;
    margin: -16px -16px 0 -16px;
    padding-left: 16px;
    padding-right: 16px;
    overflow-x: auto;
    white-space: nowrap;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }
  .category-nav::-webkit-scrollbar { display: none; }

  .cat-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    margin-right: 8px;
    background: #fff;
    color: #555;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none !important;
    border: 1px solid #e0e0e0;
    transition: all 0.15s;
  }
  .cat-pill:hover, .cat-pill:focus { color: var(--brand); }
  .cat-pill.active {
    background: var(--brand);
    color: #fff;
    border-color: var(--brand);
  }
  .cat-pill .count {
    background: rgba(0,0,0,0.1);
    padding: 1px 7px;
    border-radius: 10px;
    font-size: 11px;
  }
  .cat-pill.active .count {
    background: rgba(255,255,255,0.25);
    color: #fff;
  }

  .section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 4px 8px 4px;
    margin-top: 8px;
    scroll-margin-top: 130px;
  }
  .section-header h5 {
    margin: 0;
    font-weight: 700;
    font-size: 18px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .section-header .icon { font-size: 24px; }
  .section-header small { color: #888; font-size: 12px; }

  .cat-accent-bar {
    width: 4px;
    height: 22px;
    border-radius: 2px;
    background: #ccc;
  }
</style>
@endpush

@section('content')

<div class="mb-3 text-center">
  <h4 class="mb-1">Selamat datang! 👋</h4>
  <p class="text-muted mb-0" style="font-size:14px;">
    Anda memesan dari <strong>{{ $table->name }}</strong>. Silakan pilih menu favorit Anda.
  </p>
</div>

{{-- Search --}}
<div class="mb-2">
  <input type="text" id="search" class="form-control"
         placeholder="🔍 Cari menu..." style="border-radius:24px; padding:12px 20px;">
</div>

{{-- Kategori pill navigation (sticky) --}}
<div class="category-nav" id="category-nav">
  @php
    $totalItems = $categories->sum(fn($c) => $c->products->count()) + $uncategorized->count();
  @endphp

  <a href="#all" class="cat-pill active" data-target="top">
    <span>Semua</span>
    <span class="count">{{ $totalItems }}</span>
  </a>

  @foreach($categories as $cat)
    <a href="#cat-{{ $cat->slug }}" class="cat-pill" data-target="cat-{{ $cat->slug }}">
      <span>{{ $cat->icon ?: '📁' }} {{ $cat->name }}</span>
      <span class="count">{{ $cat->products->count() }}</span>
    </a>
  @endforeach

  @if($uncategorized->isNotEmpty())
    <a href="#cat-other" class="cat-pill" data-target="cat-other">
      <span>📦 Lainnya</span>
      <span class="count">{{ $uncategorized->count() }}</span>
    </a>
  @endif
</div>

{{-- Menu per kategori --}}
<div id="menu-list">
  @foreach($categories as $cat)
    <div class="menu-category" id="cat-{{ $cat->slug }}" data-category="{{ $cat->slug }}">
      <div class="section-header">
        <h5>
          <span class="cat-accent-bar" style="background: {{ $cat->color ?? '#ccc' }};"></span>
          <span class="icon">{{ $cat->icon ?: '📁' }}</span>
          {{ $cat->name }}
        </h5>
        <small>{{ $cat->products->count() }} item</small>
      </div>

      @foreach($cat->products as $product)
        <a href="{{ route('self_order.product', [$table->qr_token, $product->id]) }}"
           class="text-dark product-link" style="text-decoration:none;"
           data-name="{{ strtolower($product->name) }}"
           data-category="{{ $cat->slug }}">
          <div class="menu-card">
            @if($product->image)
              <img src="{{ asset('storage/' . $product->image) }}" alt="" class="menu-img">
            @else
              <div class="menu-img d-flex align-items-center justify-content-center" style="color:#bbb;">
                <span style="font-size: 32px;">{{ $cat->icon ?: '🍽️' }}</span>
              </div>
            @endif
            <div class="menu-info">
              <div class="menu-name">{{ $product->name }}</div>
              @if($product->description)
                <div class="menu-desc">{{ $product->description }}</div>
              @endif
              <div class="d-flex align-items-center justify-content-between mt-1">
                <div class="menu-price">Rp {{ number_format($product->price, 0, ',', '.') }}</div>
                @if($product->quantity <= 5)
                  <span class="menu-badge" style="background:#ffebee; color:#c62828;">
                    Stok sisa {{ $product->quantity }}
                  </span>
                @endif
              </div>
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @endforeach

  {{-- Produk tanpa kategori --}}
  @if($uncategorized->isNotEmpty())
    <div class="menu-category" id="cat-other" data-category="other">
      <div class="section-header">
        <h5>
          <span class="cat-accent-bar" style="background:#888;"></span>
          <span class="icon">📦</span>
          Lainnya
        </h5>
        <small>{{ $uncategorized->count() }} item</small>
      </div>

      @foreach($uncategorized as $product)
        <a href="{{ route('self_order.product', [$table->qr_token, $product->id]) }}"
           class="text-dark product-link" style="text-decoration:none;"
           data-name="{{ strtolower($product->name) }}"
           data-category="other">
          <div class="menu-card">
            @if($product->image)
              <img src="{{ asset('storage/' . $product->image) }}" alt="" class="menu-img">
            @else
              <div class="menu-img d-flex align-items-center justify-content-center" style="color:#bbb;">
                <span style="font-size: 32px;">📦</span>
              </div>
            @endif
            <div class="menu-info">
              <div class="menu-name">{{ $product->name }}</div>
              @if($product->description)
                <div class="menu-desc">{{ $product->description }}</div>
              @endif
              <div class="menu-price">Rp {{ number_format($product->price, 0, ',', '.') }}</div>
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @endif

  @if($categories->isEmpty() && $uncategorized->isEmpty())
    <div class="text-center text-muted py-5">
      <i class="fas fa-utensils fa-3x mb-3" style="opacity:0.3;"></i>
      <p>Belum ada menu tersedia.</p>
    </div>
  @endif

  <div id="no-results" class="text-center text-muted py-5" style="display:none;">
    <i class="fas fa-search fa-3x mb-3" style="opacity:0.3;"></i>
    <p>Menu tidak ditemukan.<br><small>Coba kata kunci lain.</small></p>
  </div>
</div>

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
(function() {
  const searchInput = document.getElementById('search');
  const noResults = document.getElementById('no-results');

  // Search filter
  searchInput.addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    let totalVisible = 0;

    document.querySelectorAll('.product-link').forEach(link => {
      const name = link.dataset.name;
      const match = !q || name.includes(q);
      link.style.display = match ? '' : 'none';
      if (match) totalVisible++;
    });

    document.querySelectorAll('.menu-category').forEach(section => {
      const hasVisible = Array.from(section.querySelectorAll('.product-link'))
        .some(l => l.style.display !== 'none');
      section.style.display = hasVisible ? '' : 'none';
    });

    noResults.style.display = totalVisible === 0 && q !== '' ? '' : 'none';
  });

  // Click pill: scroll smooth
  document.querySelectorAll('.cat-pill').forEach(pill => {
    pill.addEventListener('click', function(e) {
      e.preventDefault();
      const target = this.dataset.target;

      document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
      this.classList.add('active');

      if (target === 'top') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else {
        const el = document.getElementById(target);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // Auto highlight pill saat scroll
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const categoryKey = entry.target.dataset.category;
        document.querySelectorAll('.cat-pill').forEach(p => {
          p.classList.toggle('active', p.dataset.target === 'cat-' + categoryKey);
        });
      }
    });
  }, { rootMargin: '-30% 0px -60% 0px', threshold: 0 });

  document.querySelectorAll('.menu-category').forEach(cat => observer.observe(cat));
})();
</script>
@endpush

@endsection
