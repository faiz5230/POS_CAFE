@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
  <h1 class="mb-3">📊 Dashboard Inventory</h1>

  <div class="row mb-3">
    <div class="col-md-4 mb-3">
      <div class="card bg-primary text-white">
        <div class="card-body">
          <h6>Total Item Aktif</h6>
          <h2 class="m-0">{{ $totalItems }}</h2>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card bg-success text-white">
        <div class="card-body">
          <h6>Total Nilai Stok</h6>
          <h2 class="m-0">Rp {{ number_format($totalValue, 0, ',', '.') }}</h2>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card bg-warning text-dark">
        <div class="card-body">
          <h6>Item Low Stock</h6>
          <h2 class="m-0">{{ $lowStock->count() }}</h2>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header bg-warning text-dark">
          <h5 class="m-0">⚠️ Low Stock Alert ({{ $lowStock->count() }})</h5>
        </div>
        <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
          @forelse($lowStock as $item)
            <div class="border-bottom p-3 d-flex justify-content-between align-items-center">
              <div>
                <strong>{{ $item->name }}</strong>
                <br><small class="text-muted">{{ $item->category->name ?? '' }} · {{ $item->subcategory->name ?? '' }}</small>
              </div>
              <div class="text-right">
                <strong class="text-danger">{{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }} {{ $item->unit }}</strong>
                <br><small class="text-muted">Min: {{ rtrim(rtrim(number_format($item->min_stock, 3, '.', ','), '0'), '.') }}</small>
              </div>
            </div>
          @empty
            <p class="text-muted text-center py-4">✅ Semua stok aman</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="m-0">📜 Pergerakan Stok Terakhir</h5>
        </div>
        <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
          @forelse($recentMovements as $m)
            <div class="border-bottom p-2" style="font-size: 13px;">
              <div class="d-flex justify-content-between">
                <strong>{{ $m->supplierItem->name ?? '?' }}</strong>
                @if($m->quantity > 0)
                  <span class="text-success">+{{ rtrim(rtrim(number_format($m->quantity, 3, '.', ','), '0'), '.') }}</span>
                @else
                  <span class="text-danger">{{ rtrim(rtrim(number_format($m->quantity, 3, '.', ','), '0'), '.') }}</span>
                @endif
              </div>
              <small class="text-muted">
                {{ $m->typeLabel() }} · {{ $m->created_at->diffForHumans() }} · {{ $m->user->first_name ?? 'system' }}
              </small>
            </div>
          @empty
            <p class="text-muted text-center py-4">Belum ada pergerakan</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
