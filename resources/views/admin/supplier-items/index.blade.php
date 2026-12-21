@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📦 Master Item Supplier</h1>
      <small class="text-muted">Daftar bahan & barang yang dibeli dari supplier</small>
    </div>
    <a href="{{ route('admin.supplier-items.create') }}" class="btn btn-primary">
      <i class="fas fa-plus"></i> Tambah Item
    </a>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  @if($totalLowStock > 0)
    <div class="alert alert-warning">
      ⚠️ <strong>{{ $totalLowStock }} item</strong> memiliki stok di bawah batas minimum.
      <a href="?low_stock=1" class="alert-link">Lihat saja yang low stock →</a>
    </div>
  @endif

  <div class="card">
    <div class="card-header">
      <form method="GET" class="row align-items-end g-2">
        <div class="col-md-3">
          <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="🔍 Cari nama/kode...">
        </div>
        <div class="col-md-2">
          <select name="category_id" class="form-control" onchange="this.form.submit()">
            <option value="">— Semua Kategori —</option>
            @foreach($categories as $c)
              <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>
                {{ $c->icon }} {{ $c->name }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="subcategory_id" class="form-control" onchange="this.form.submit()">
            <option value="">— Semua Sub —</option>
            @foreach($subcategories as $s)
              <option value="{{ $s->id }}" {{ request('subcategory_id') == $s->id ? 'selected' : '' }}>
                {{ $s->icon }} {{ $s->name }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label>
            <input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }} onchange="this.form.submit()">
            Low stock only
          </label>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary">Filter</button>
          @if(request()->hasAny(['q', 'category_id', 'subcategory_id', 'low_stock']))
            <a href="{{ route('admin.supplier-items.index') }}" class="btn btn-link">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="card-body p-0">
      <table class="table table-hover m-0">
        <thead class="thead-light">
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th>Dapur</th>
            <th>Satuan</th>
            <th class="text-right">Stok</th>
            <th class="text-right">Min</th>
            <th class="text-right">Avg Price</th>
            <th class="text-center">Status</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($items as $item)
            <tr class="{{ $item->isLowStock() ? 'table-warning' : '' }}">
              <td><code>{{ $item->code }}</code></td>
              <td><strong>{{ $item->name }}</strong></td>
              <td>
                @if($item->category)
                  <span class="badge" style="background:{{ $item->category->color ?? '#6c757d' }}; color:#fff;">
                    {{ $item->category->icon }} {{ $item->category->name }}
                  </span>
                @endif
              </td>
              <td>
                @if($item->subcategory)
                  <small>{{ $item->subcategory->icon }} {{ $item->subcategory->name }}</small>
                @endif
              </td>
              <td><small>{{ $item->unit }}</small></td>
              <td class="text-right">
                @if($item->isLowStock())
                  <strong class="text-danger">{{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }}</strong>
                  <i class="fas fa-exclamation-triangle text-warning"></i>
                @else
                  {{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }}
                @endif
              </td>
              <td class="text-right text-muted">
                <small>{{ rtrim(rtrim(number_format($item->min_stock, 3, '.', ','), '0'), '.') }}</small>
              </td>
              <td class="text-right">
                <small>Rp {{ number_format($item->avg_price, 0, ',', '.') }}</small>
              </td>
              <td class="text-center">
                @if($item->is_active)
                  <span class="badge badge-success">Aktif</span>
                @else
                  <span class="badge badge-secondary">Nonaktif</span>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('admin.stock.history', $item) }}" class="btn btn-sm btn-info" title="History stok">
                  <i class="fas fa-history"></i>
                </a>
                <a href="{{ route('admin.stock.adjust-form', $item) }}" class="btn btn-sm btn-warning" title="Adjust stok">
                  <i class="fas fa-balance-scale"></i>
                </a>
                <a href="{{ route('admin.supplier-items.edit', $item) }}" class="btn btn-sm btn-primary">
                  <i class="fas fa-edit"></i>
                </a>
                <form action="{{ route('admin.supplier-items.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus item?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada item.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $items->appends(request()->query())->links() }}</div>
</div>
@endsection
