@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📊 Stok Bahan & Inventory</h1>
      <small class="text-muted">Stok saat ini semua item supplier</small>
    </div>
    <a href="{{ route('admin.stock.dashboard') }}" class="btn btn-info">
      <i class="fas fa-chart-line"></i> Dashboard
    </a>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  @if($lowStockCount > 0)
    <div class="alert alert-warning">
      ⚠️ <strong>{{ $lowStockCount }} item</strong> low stock.
      <a href="?low_only=1" class="alert-link">Lihat semua →</a>
    </div>
  @endif

  <div class="card">
    <div class="card-header">
      <form method="GET" class="form-inline">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2" placeholder="🔍 Cari...">
        <select name="category_id" class="form-control mr-2" onchange="this.form.submit()">
          <option value="">— Kategori —</option>
          @foreach($categories as $c)
            <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>
              {{ $c->icon }} {{ $c->name }}
            </option>
          @endforeach
        </select>
        <label>
          <input type="checkbox" name="low_only" value="1" {{ request('low_only') ? 'checked' : '' }} onchange="this.form.submit()">
          Low only
        </label>
      </form>
    </div>

    <div class="card-body p-0">
      <table class="table table-hover m-0">
        <thead class="thead-light">
          <tr>
            <th>Item</th>
            <th>Kategori</th>
            <th class="text-right">Stok</th>
            <th class="text-right">Min</th>
            <th class="text-right">Nilai</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($items as $item)
            <tr class="{{ $item->isLowStock() ? 'table-warning' : '' }}">
              <td>
                <strong>{{ $item->name }}</strong>
                <small class="text-muted d-block">{{ $item->code }}</small>
              </td>
              <td>
                <small>{{ $item->category->icon ?? '' }} {{ $item->category->name ?? '-' }}</small>
                @if($item->subcategory)
                  <br><small class="text-muted">{{ $item->subcategory->name }}</small>
                @endif
              </td>
              <td class="text-right">
                <strong>{{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }}</strong>
                <small>{{ $item->unit }}</small>
                @if($item->isLowStock())
                  <i class="fas fa-exclamation-triangle text-danger"></i>
                @endif
              </td>
              <td class="text-right text-muted">
                {{ rtrim(rtrim(number_format($item->min_stock, 3, '.', ','), '0'), '.') }}
              </td>
              <td class="text-right">
                <small>Rp {{ number_format($item->current_stock * $item->avg_price, 0, ',', '.') }}</small>
              </td>
              <td class="text-center">
                <a href="{{ route('admin.stock.history', $item) }}" class="btn btn-sm btn-info">
                  <i class="fas fa-history"></i>
                </a>
                <a href="{{ route('admin.stock.adjust-form', $item) }}" class="btn btn-sm btn-warning">
                  <i class="fas fa-balance-scale"></i> Adjust
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $items->appends(request()->query())->links() }}</div>
</div>
@endsection
