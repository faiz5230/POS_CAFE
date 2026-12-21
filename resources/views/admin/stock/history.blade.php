@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📜 History Stok: {{ $item->name }}</h1>
      <small class="text-muted">
        Kode: {{ $item->code }} ·
        Stok saat ini: <strong>{{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }} {{ $item->unit }}</strong>
      </small>
    </div>
    <div>
      <a href="{{ route('admin.stock.adjust-form', $item) }}" class="btn btn-warning">
        <i class="fas fa-balance-scale"></i> Adjust Stok
      </a>
      <a href="{{ route('admin.stock.index') }}" class="btn btn-secondary">← Kembali</a>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <form method="GET" class="form-inline">
        <select name="type" class="form-control" onchange="this.form.submit()">
          <option value="">— Semua Tipe —</option>
          <option value="purchase"   {{ request('type') == 'purchase' ? 'selected' : '' }}>📥 Pembelian</option>
          <option value="usage"      {{ request('type') == 'usage' ? 'selected' : '' }}>🍽️ Pemakaian</option>
          <option value="adjustment" {{ request('type') == 'adjustment' ? 'selected' : '' }}>🔧 Koreksi</option>
          <option value="waste"      {{ request('type') == 'waste' ? 'selected' : '' }}>🗑️ Rusak</option>
        </select>
      </form>
    </div>
    <div class="card-body p-0">
      <table class="table table-sm m-0">
        <thead class="thead-light">
          <tr>
            <th>Tanggal</th>
            <th>Tipe</th>
            <th class="text-right">Quantity</th>
            <th class="text-right">Sebelum</th>
            <th class="text-right">Sesudah</th>
            <th class="text-right">Nilai</th>
            <th>Catatan</th>
            <th>User</th>
          </tr>
        </thead>
        <tbody>
          @forelse($movements as $m)
            <tr>
              <td>
                <small>{{ $m->created_at->format('d M Y H:i') }}</small>
              </td>
              <td>
                <span class="badge badge-light">{{ $m->typeLabel() }}</span>
              </td>
              <td class="text-right">
                @if($m->quantity > 0)
                  <strong class="text-success">+{{ rtrim(rtrim(number_format($m->quantity, 3, '.', ','), '0'), '.') }}</strong>
                @else
                  <strong class="text-danger">{{ rtrim(rtrim(number_format($m->quantity, 3, '.', ','), '0'), '.') }}</strong>
                @endif
                <small>{{ $item->unit }}</small>
              </td>
              <td class="text-right">{{ rtrim(rtrim(number_format($m->stock_before, 3, '.', ','), '0'), '.') }}</td>
              <td class="text-right"><strong>{{ rtrim(rtrim(number_format($m->stock_after, 3, '.', ','), '0'), '.') }}</strong></td>
              <td class="text-right">
                @if($m->total_value)
                  <small>Rp {{ number_format($m->total_value, 0, ',', '.') }}</small>
                @endif
              </td>
              <td><small>{{ $m->notes }}</small></td>
              <td>
                <small>{{ $m->user->first_name ?? 'system' }}</small>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada history.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $movements->links() }}</div>
</div>
@endsection
