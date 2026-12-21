@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0">📊 Dashboard Stok</h1>
    <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-cog"></i> Pengaturan
    </a>
  </div>

  {{-- Strict Mode Banner --}}
  @php
    $strictMode = \App\Models\AppSetting::get('strict_stock_mode', true);
  @endphp
  @if($strictMode)
    <div class="alert alert-success">
      <strong>🔒 Strict Stock Mode AKTIF</strong> — Order akan di-block kalau stok bahan tidak cukup.
      <a href="{{ route('admin.settings.index') }}" class="float-right">Pengaturan →</a>
    </div>
  @else
    <div class="alert alert-warning">
      <strong>⚠️ Mode Panik AKTIF</strong> — Order tetap jalan walaupun stok minus.
      Aktifkan kembali Strict Mode setelah stok di-update.
      <a href="{{ route('admin.settings.index') }}" class="float-right">Pengaturan →</a>
    </div>
  @endif

  {{-- Stat Cards --}}
  <div class="row mb-3">
    <div class="col-md-3 col-6 mb-2">
      <div class="card text-center">
        <div class="card-body">
          <small class="text-muted">Total Item</small>
          <h2 class="m-0">{{ $totalItems }}</h2>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card text-center {{ $lowStockCount > 0 ? 'border-warning' : '' }}">
        <div class="card-body">
          <small class="text-muted">Stok Menipis</small>
          <h2 class="m-0 text-warning">{{ $lowStockCount }}</h2>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card text-center {{ $outOfStockCount > 0 ? 'border-danger' : '' }}">
        <div class="card-body">
          <small class="text-muted">Stok Habis</small>
          <h2 class="m-0 text-danger">{{ $outOfStockCount }}</h2>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card text-center">
        <div class="card-body">
          <small class="text-muted">Total Nilai</small>
          <h4 class="m-0 text-primary">Rp {{ number_format($totalValue, 0, ',', '.') }}</h4>
        </div>
      </div>
    </div>
  </div>

  {{-- Low Stock Alert --}}
  @if($lowStockItems->isNotEmpty())
    <div class="card mb-3 border-warning">
      <div class="card-header bg-warning text-dark">
        <strong>⚠️ Stok Menipis ({{ $lowStockItems->count() }})</strong>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm m-0">
          <thead class="thead-light">
            <tr>
              <th>Item</th>
              <th>Kategori</th>
              <th class="text-right">Stok</th>
              <th class="text-right">Min</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($lowStockItems as $item)
              <tr>
                <td>{{ $item->code }} · {{ $item->name }}</td>
                <td><small>{{ $item->category->name ?? '-' }}</small></td>
                <td class="text-right">
                  @if($item->current_stock < 0)
                    <span class="badge badge-danger">{{ $item->current_stock }} {{ $item->unit }} (MINUS!)</span>
                  @elseif($item->current_stock == 0)
                    <span class="badge badge-danger">Habis</span>
                  @else
                    <strong>{{ $item->current_stock }} {{ $item->unit }}</strong>
                  @endif
                </td>
                <td class="text-right text-muted">{{ $item->min_stock }} {{ $item->unit }}</td>
                <td class="text-center">
                  <a href="{{ route('admin.stock.adjust-form', $item) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Adjust
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  {{-- Recent Movements --}}
  <div class="card">
    <div class="card-header">
      <strong>📜 Pergerakan Stok Terakhir</strong>
      <a href="{{ route('admin.stock.index') }}" class="btn btn-sm btn-outline-primary float-right">
        Lihat Semua →
      </a>
    </div>
    <div class="card-body p-0">
      @if($recentMovements->isEmpty())
        <p class="text-muted text-center py-3">Belum ada pergerakan stok.</p>
      @else
        <table class="table table-sm m-0">
          <thead class="thead-light">
            <tr>
              <th>Waktu</th>
              <th>Item</th>
              <th>Jenis</th>
              <th class="text-right">Qty</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            @foreach($recentMovements as $m)
              <tr>
                <td><small>{{ $m->created_at->format('d M H:i') }}</small></td>
                <td>{{ $m->supplierItem->name ?? '?' }}</td>
                <td>
                  @switch($m->type)
                    @case('purchase')   <span class="badge badge-success">Pembelian</span> @break
                    @case('usage')      <span class="badge badge-info">Pemakaian</span> @break
                    @case('waste')      <span class="badge badge-danger">Pembuangan</span> @break
                    @case('adjustment') <span class="badge badge-secondary">Adjustment</span> @break
                  @endswitch
                </td>
                <td class="text-right">
                  @if($m->quantity > 0)
                    <span class="text-success">+{{ $m->quantity }}</span>
                  @else
                    <span class="text-danger">{{ $m->quantity }}</span>
                  @endif
                  {{ $m->supplierItem->unit ?? '' }}
                </td>
                <td><small>{{ Str::limit($m->notes, 60) }}</small></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>
</div>
@endsection
