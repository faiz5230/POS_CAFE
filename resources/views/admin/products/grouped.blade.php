@extends('layouts.admin')

@push('styles')
<style>
  .category-block {
    margin-bottom: 24px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    overflow: hidden;
  }
  .category-block-header {
    padding: 16px 20px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    user-select: none;
    transition: background 0.15s;
  }
  .category-block-header:hover { background: #e9ecef; }
  .category-block-header .left {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .category-block-header .icon-large {
    font-size: 32px;
  }
  .category-block-header h4 {
    margin: 0;
    font-weight: 700;
  }
  .category-block-header .color-accent {
    width: 6px;
    height: 36px;
    border-radius: 3px;
  }
  .category-block-header .stats {
    display: flex;
    gap: 16px;
    align-items: center;
    font-size: 13px;
  }
  .category-block-header .stat-item {
    text-align: center;
  }
  .category-block-header .stat-item .value {
    font-weight: 700;
    font-size: 15px;
    display: block;
  }
  .category-block-header .stat-item .label {
    color: #888;
    font-size: 11px;
  }
  .category-block-header .chevron {
    font-size: 14px;
    color: #888;
    transition: transform 0.2s;
  }
  .category-block.collapsed .chevron { transform: rotate(-90deg); }
  .category-block.collapsed .category-block-body { display: none; }

  .category-block-body {
    padding: 0;
  }
  .product-row:hover { background: #f8f9fa; }
  .search-highlight { background: #fff59d; padding: 1px 3px; border-radius: 2px; }

  .no-products-msg {
    padding: 30px;
    text-align: center;
    color: #aaa;
    font-style: italic;
  }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0">
      <i class="fas fa-layer-group"></i> Produk per Kategori
    </h1>
    <div>
      <a href="{{ route('categories.index') }}" class="btn btn-info">
        <i class="fas fa-tags"></i> Kelola Kategori
      </a>
      <a href="{{ route('products.index') }}" class="btn btn-secondary">
        <i class="fas fa-list"></i> View Flat List
      </a>
      <a href="{{ route('products.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Produk
      </a>
    </div>
  </div>

  {{-- Summary Cards --}}
  <div class="row mb-3">
    <div class="col-md-2">
      <div class="info-box">
        <span class="info-box-icon bg-primary"><i class="fas fa-box"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Total Produk</span>
          <span class="info-box-number">{{ $summary['total_products'] }}</span>
        </div>
      </div>
    </div>
    <div class="col-md-2">
      <div class="info-box">
        <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Aktif</span>
          <span class="info-box-number">{{ $summary['total_active'] }}</span>
        </div>
      </div>
    </div>
    <div class="col-md-2">
      <div class="info-box">
        <span class="info-box-icon bg-info"><i class="fas fa-cubes"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Total Stok</span>
          <span class="info-box-number">{{ number_format($summary['total_stock']) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="info-box">
        <span class="info-box-icon bg-warning"><i class="fas fa-coins"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Nilai Stok Total</span>
          <span class="info-box-number" style="font-size:16px;">
            Rp {{ number_format($summary['total_stock_value'], 0, ',', '.') }}
          </span>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="info-box">
        <span class="info-box-icon {{ $summary['low_stock_count'] > 0 ? 'bg-danger' : 'bg-secondary' }}">
          <i class="fas fa-exclamation-triangle"></i>
        </span>
        <div class="info-box-content">
          <span class="info-box-text">Stok Menipis (≤5)</span>
          <span class="info-box-number">{{ $summary['low_stock_count'] }} produk</span>
        </div>
      </div>
    </div>
  </div>

  {{-- Global search + controls --}}
  <div class="card mb-3">
    <div class="card-body d-flex align-items-center justify-content-between">
      <div class="form-inline">
        <input type="text" id="global-search" class="form-control"
               placeholder="🔍 Cari produk di semua kategori..." style="width: 350px;">
      </div>
      <div>
        <button class="btn btn-sm btn-outline-secondary" id="expand-all">
          <i class="fas fa-chevron-down"></i> Expand All
        </button>
        <button class="btn btn-sm btn-outline-secondary" id="collapse-all">
          <i class="fas fa-chevron-right"></i> Collapse All
        </button>
      </div>
    </div>
  </div>

  {{-- Category blocks --}}
  @foreach($categories as $cat)
    @php
      $products = $cat->products;
      $totalValue = $products->sum(fn($p) => $p->price * $p->quantity);
      $totalQty = $products->sum('quantity');
      $lowStock = $products->filter(fn($p) => $p->quantity <= 5)->count();
    @endphp

    <div class="category-block" data-category="{{ $cat->slug }}">
      <div class="category-block-header" onclick="toggleCategory(this)">
        <div class="left">
          <div class="color-accent" style="background: {{ $cat->color ?? '#ccc' }};"></div>
          <span class="icon-large">{{ $cat->icon ?: '📁' }}</span>
          <div>
            <h4>{{ $cat->name }}</h4>
            @if($cat->description)
              <small class="text-muted">{{ $cat->description }}</small>
            @endif
          </div>
        </div>
        <div class="stats">
          <div class="stat-item">
            <span class="value">{{ $products->count() }}</span>
            <span class="label">Produk</span>
          </div>
          <div class="stat-item">
            <span class="value">{{ number_format($totalQty) }}</span>
            <span class="label">Stok</span>
          </div>
          <div class="stat-item">
            <span class="value">Rp {{ number_format($totalValue, 0, ',', '.') }}</span>
            <span class="label">Nilai Stok</span>
          </div>
          @if($lowStock > 0)
            <span class="badge badge-danger">{{ $lowStock }} menipis</span>
          @endif
          <a href="{{ route('categories.products', $cat) }}" class="btn btn-sm btn-outline-primary"
             onclick="event.stopPropagation()" title="Detail kategori">
            <i class="fas fa-external-link-alt"></i>
          </a>
          <i class="fas fa-chevron-down chevron"></i>
        </div>
      </div>

      <div class="category-block-body">
        @if($products->isEmpty())
          <div class="no-products-msg">
            <i class="fas fa-inbox fa-2x mb-2"></i><br>
            Belum ada produk di kategori ini.
            <br><a href="{{ route('products.create') }}?category_id={{ $cat->id }}" class="btn btn-sm btn-primary mt-2">
              <i class="fas fa-plus"></i> Tambah
            </a>
          </div>
        @else
          <table class="table table-sm mb-0">
            <thead class="thead-light">
              <tr>
                <th style="width:60px;">Gambar</th>
                <th>Nama</th>
                <th>Barcode</th>
                <th class="text-right">Harga</th>
                <th class="text-center">Stok</th>
                <th class="text-center">Status</th>
                <th class="text-center" style="width:100px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($products as $product)
                <tr class="product-row"
                    data-name="{{ strtolower($product->name) }}"
                    data-barcode="{{ strtolower($product->barcode) }}">
                  <td>
                    @if($product->image)
                      <img src="{{ asset('storage/' . $product->image) }}"
                           style="width:40px; height:40px; object-fit:cover; border-radius:4px;">
                    @else
                      <div style="width:40px; height:40px; background:#eee; border-radius:4px;
                                  display:flex; align-items:center; justify-content:center;">
                        {{ $cat->icon ?: '📦' }}
                      </div>
                    @endif
                  </td>
                  <td><strong>{{ $product->name }}</strong></td>
                  <td><code>{{ $product->barcode }}</code></td>
                  <td class="text-right">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                  <td class="text-center">
                    @if($product->quantity <= 5)
                      <span class="badge badge-danger">{{ $product->quantity }}</span>
                    @elseif($product->quantity <= 20)
                      <span class="badge badge-warning">{{ $product->quantity }}</span>
                    @else
                      <span class="badge badge-success">{{ $product->quantity }}</span>
                    @endif
                  </td>
                  <td class="text-center">
                    @if($product->status)
                      <i class="fas fa-check text-success"></i>
                    @else
                      <i class="fas fa-times text-danger"></i>
                    @endif
                  </td>
                  <td class="text-center">
                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning">
                      <i class="fas fa-edit"></i>
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @endif
      </div>
    </div>
  @endforeach

  {{-- Uncategorized products --}}
  @if($uncategorized->isNotEmpty())
    <div class="category-block" data-category="uncategorized" style="border-color: #ffc107;">
      <div class="category-block-header" style="background: #fff8e1;" onclick="toggleCategory(this)">
        <div class="left">
          <div class="color-accent" style="background: #ffc107;"></div>
          <span class="icon-large">⚠️</span>
          <div>
            <h4>Produk Tanpa Kategori</h4>
            <small class="text-muted">Produk-produk yang belum di-assign ke kategori mana pun</small>
          </div>
        </div>
        <div class="stats">
          <div class="stat-item">
            <span class="value">{{ $uncategorized->count() }}</span>
            <span class="label">Produk</span>
          </div>
          <i class="fas fa-chevron-down chevron"></i>
        </div>
      </div>

      <div class="category-block-body">
        <table class="table table-sm mb-0">
          <thead class="thead-light">
            <tr>
              <th style="width:60px;">Gambar</th>
              <th>Nama</th>
              <th>Barcode</th>
              <th class="text-right">Harga</th>
              <th class="text-center">Stok</th>
              <th class="text-center" style="width:100px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($uncategorized as $product)
              <tr class="product-row"
                  data-name="{{ strtolower($product->name) }}"
                  data-barcode="{{ strtolower($product->barcode) }}">
                <td>
                  @if($product->image)
                    <img src="{{ asset('storage/' . $product->image) }}"
                         style="width:40px; height:40px; object-fit:cover; border-radius:4px;">
                  @else
                    <div style="width:40px; height:40px; background:#eee; border-radius:4px;
                                display:flex; align-items:center; justify-content:center;">📦</div>
                  @endif
                </td>
                <td><strong>{{ $product->name }}</strong></td>
                <td><code>{{ $product->barcode }}</code></td>
                <td class="text-right">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                <td class="text-center">
                  <span class="badge badge-secondary">{{ $product->quantity }}</span>
                </td>
                <td class="text-center">
                  <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning" title="Edit & Assign">
                    <i class="fas fa-edit"></i>
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  @if($categories->isEmpty() && $uncategorized->isEmpty())
    <div class="alert alert-info text-center">
      <i class="fas fa-info-circle fa-2x mb-2"></i>
      <h5>Belum ada produk dan kategori.</h5>
      <p>Mulai dengan membuat kategori dulu, baru tambahkan produk.</p>
      <a href="{{ route('categories.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Buat Kategori
      </a>
    </div>
  @endif

  <div id="no-search-result" class="alert alert-warning text-center" style="display:none;">
    <i class="fas fa-search"></i> Tidak ada produk yang cocok dengan pencarian.
  </div>
</div>

<script>
function toggleCategory(header) {
  const block = header.parentElement;
  block.classList.toggle('collapsed');
}

(function() {
  const searchInput = document.getElementById('global-search');
  const expandBtn = document.getElementById('expand-all');
  const collapseBtn = document.getElementById('collapse-all');
  const noResult = document.getElementById('no-search-result');

  expandBtn?.addEventListener('click', () => {
    document.querySelectorAll('.category-block').forEach(b => b.classList.remove('collapsed'));
  });

  collapseBtn?.addEventListener('click', () => {
    document.querySelectorAll('.category-block').forEach(b => b.classList.add('collapsed'));
  });

  searchInput?.addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    let totalMatches = 0;

    document.querySelectorAll('.category-block').forEach(block => {
      let blockMatches = 0;
      block.querySelectorAll('.product-row').forEach(row => {
        const name = row.dataset.name || '';
        const barcode = row.dataset.barcode || '';
        const match = !q || name.includes(q) || barcode.includes(q);
        row.style.display = match ? '' : 'none';
        if (match) {
          blockMatches++;
          totalMatches++;
        }
      });

      // Sembunyikan kategori kalau tidak ada match
      if (q && blockMatches === 0) {
        block.style.display = 'none';
      } else {
        block.style.display = '';
        // Auto-expand yang ada match saat search
        if (q && blockMatches > 0) {
          block.classList.remove('collapsed');
        }
      }
    });

    noResult.style.display = (q && totalMatches === 0) ? '' : 'none';
  });
})();
</script>
@endsection
