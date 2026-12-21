@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  {{-- Breadcrumb --}}
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb bg-light">
      <li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Kategori</a></li>
      <li class="breadcrumb-item active">{{ $category->icon }} {{ $category->name }}</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-start mb-3">
    <div>
      <h1 class="m-0">
        <span style="font-size: 40px;">{{ $category->icon ?: '📁' }}</span>
        {{ $category->name }}
        @if(!$category->is_active)
          <span class="badge badge-danger" style="font-size: 14px;">NONAKTIF</span>
        @endif
      </h1>
      @if($category->description)
        <p class="text-muted mt-2 mb-0">{{ $category->description }}</p>
      @endif
    </div>
    <div>
      <a href="{{ route('categories.edit', $category) }}" class="btn btn-warning">
        <i class="fas fa-edit"></i> Edit Kategori
      </a>
      <a href="{{ route('products.create') }}?category_id={{ $category->id }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Produk
      </a>
    </div>
  </div>

  {{-- Category accent bar --}}
  @if($category->color)
    <div style="height: 6px; background: {{ $category->color }}; border-radius: 3px;" class="mb-3"></div>
  @endif

  {{-- Summary --}}
  <div class="row mb-3">
    <div class="col-md-4">
      <div class="info-box">
        <span class="info-box-icon" style="background: {{ $category->color ?? '#6c757d' }}; color: white;">
          <i class="fas fa-box"></i>
        </span>
        <div class="info-box-content">
          <span class="info-box-text">Total Produk</span>
          <span class="info-box-number">{{ $category->products()->count() }} jenis</span>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="info-box">
        <span class="info-box-icon bg-success">
          <i class="fas fa-cubes"></i>
        </span>
        <div class="info-box-content">
          <span class="info-box-text">Total Stok</span>
          <span class="info-box-number">{{ number_format($totalItems) }} item</span>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="info-box">
        <span class="info-box-icon bg-warning">
          <i class="fas fa-coins"></i>
        </span>
        <div class="info-box-content">
          <span class="info-box-text">Nilai Stok</span>
          <span class="info-box-number">Rp {{ number_format($totalStockValue, 0, ',', '.') }}</span>
        </div>
      </div>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  <div class="row">
    {{-- Main content --}}
    <div class="col-md-9">
      <div class="card">
        <div class="card-header">
          <form method="GET" class="form-inline">
            <div class="input-group" style="width: 300px;">
              <input type="text" name="search" value="{{ request('search') }}"
                     class="form-control" placeholder="🔍 Cari nama / barcode...">
              <div class="input-group-append">
                <button class="btn btn-primary"><i class="fas fa-search"></i></button>
              </div>
            </div>

            <select name="status" class="form-control ml-2" onchange="this.form.submit()">
              <option value="">— Semua Status —</option>
              <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
              <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>

            @if(request()->hasAny(['search', 'status']))
              <a href="{{ route('categories.products', $category) }}" class="btn btn-link">Reset</a>
            @endif
          </form>
        </div>

        <div class="card-body p-0">
          <form method="POST" action="{{ route('categories.move-products', $category) }}" id="bulk-form">
            @csrf
            <table class="table table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th style="width:40px;" class="text-center">
                    <input type="checkbox" id="select-all">
                  </th>
                  <th style="width:70px;">Gambar</th>
                  <th>Nama</th>
                  <th>Barcode</th>
                  <th class="text-right">Harga Jual</th>
                  <th class="text-center">Stok</th>
                  <th class="text-center">Status</th>
                  <th class="text-center" style="width:120px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($products as $product)
                  <tr>
                    <td class="text-center">
                      <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="product-check">
                    </td>
                    <td>
                      @if($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}"
                             alt="{{ $product->name }}"
                             style="width:50px; height:50px; object-fit:cover; border-radius:6px;">
                      @else
                        <div style="width:50px; height:50px; background:#eee; border-radius:6px;
                                    display:flex; align-items:center; justify-content:center; font-size:22px;">
                          {{ $category->icon ?: '📁' }}
                        </div>
                      @endif
                    </td>
                    <td>
                      <strong>{{ $product->name }}</strong>
                      @if($product->description)
                        <br><small class="text-muted">{{ Str::limit($product->description, 60) }}</small>
                      @endif
                    </td>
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
                      <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning" title="Edit">
                        <i class="fas fa-edit"></i>
                      </a>
                      <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-info" title="Detail">
                        <i class="fas fa-eye"></i>
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="8" class="text-center py-5 text-muted">
                    @if(request()->hasAny(['search', 'status']))
                      Tidak ada produk yang cocok dengan filter.
                    @else
                      Belum ada produk di kategori ini.
                      <br><a href="{{ route('products.create') }}?category_id={{ $category->id }}" class="btn btn-sm btn-primary mt-2">
                        <i class="fas fa-plus"></i> Tambah Produk Pertama
                      </a>
                    @endif
                  </td></tr>
                @endforelse
              </tbody>
            </table>

            {{-- Bulk action bar --}}
            <div id="bulk-bar" class="bg-light p-3 border-top" style="display:none;">
              <div class="d-flex align-items-center justify-content-between">
                <span>
                  <strong id="selected-count">0</strong> produk terpilih
                </span>
                <div>
                  <label class="mr-2 mb-0">Pindahkan ke:</label>
                  <select name="target_category_id" class="form-control d-inline-block" style="width:auto;">
                    <option value="">— Tanpa Kategori —</option>
                    @foreach($otherCategories as $c)
                      <option value="{{ $c->id }}">{{ $c->icon }} {{ $c->name }}</option>
                    @endforeach
                  </select>
                  <button type="submit" class="btn btn-primary ml-2"
                          onclick="return confirm('Pindahkan produk terpilih?')">
                    <i class="fas fa-exchange-alt"></i> Pindahkan
                  </button>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="mt-3">
        {{ $products->appends(request()->all())->links() }}
      </div>
    </div>

    {{-- Sidebar: Quick switch kategori lain --}}
    <div class="col-md-3">
      <div class="card">
        <div class="card-header">
          <strong><i class="fas fa-exchange-alt"></i> Kategori Lain</strong>
        </div>
        <div class="list-group list-group-flush">
          <a href="{{ route('categories.index') }}" class="list-group-item list-group-item-action">
            <i class="fas fa-list"></i> Semua Kategori
          </a>
          @foreach($otherCategories as $other)
            <a href="{{ route('categories.products', $other) }}"
               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
              <span>{{ $other->icon }} {{ $other->name }}</span>
              <span class="badge badge-primary badge-pill">{{ $other->products_count }}</span>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const selectAll = document.getElementById('select-all');
  const checks = document.querySelectorAll('.product-check');
  const bulkBar = document.getElementById('bulk-bar');
  const selectedCount = document.getElementById('selected-count');

  function updateBulkBar() {
    const n = document.querySelectorAll('.product-check:checked').length;
    selectedCount.textContent = n;
    bulkBar.style.display = n > 0 ? '' : 'none';
  }

  selectAll?.addEventListener('change', function() {
    checks.forEach(cb => cb.checked = selectAll.checked);
    updateBulkBar();
  });

  checks.forEach(cb => cb.addEventListener('change', updateBulkBar));
})();
</script>
@endsection
