@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">
        <i class="fas fa-chair"></i> Meja Aktif
      </h1>
      <small class="text-muted">Daftar meja yang punya pesanan belum dibayar</small>
    </div>
    <span class="badge badge-info" style="font-size: 14px; padding: 8px 12px;">
      🔴 Live · Refresh tiap 15 detik
    </span>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  @if($tables->isEmpty())
    <div class="card">
      <div class="card-body text-center py-5 text-muted">
        <i class="fas fa-chair fa-4x mb-3" style="opacity: 0.3;"></i>
        <h4>Tidak Ada Meja Aktif</h4>
        <p>Belum ada pesanan dari customer hari ini.</p>
      </div>
    </div>
  @else
    <div class="row">
      @foreach($tables as $table)
        <div class="col-md-6 col-lg-4 mb-3">
          <div class="card border-{{ $table->ready_to_bill ? 'success' : 'warning' }}"
               style="border-width: 2px;">

            {{-- Header meja --}}
            <div class="card-header {{ $table->ready_to_bill ? 'bg-success' : 'bg-warning' }} text-white">
              <div class="d-flex justify-content-between align-items-center">
                <h4 class="m-0">
                  🪑 Meja {{ $table->number }}
                </h4>
                @if($table->ready_to_bill)
                  <span class="badge badge-light text-success">
                    💰 Siap Bayar
                  </span>
                @else
                  <span class="badge badge-light text-warning">
                    ⏳ Sedang Diproses
                  </span>
                @endif
              </div>
            </div>

            {{-- Body --}}
            <div class="card-body">
              <div class="row mb-3 text-center">
                <div class="col-4">
                  <small class="text-muted">Pesanan</small>
                  <h4 class="m-0">{{ $table->orders_count }}</h4>
                </div>
                <div class="col-4">
                  <small class="text-muted">Item</small>
                  <h4 class="m-0">{{ $table->items_count }}</h4>
                </div>
                <div class="col-4">
                  <small class="text-muted">Total</small>
                  <h4 class="m-0 text-primary">
                    Rp {{ number_format($table->total_amount, 0, ',', '.') }}
                  </h4>
                </div>
              </div>

              {{-- Daftar pesanan singkat --}}
              <div style="max-height: 150px; overflow-y: auto;" class="mb-3">
                @foreach($table->orders as $order)
                  <div class="border-bottom pb-2 mb-2">
                    <div class="d-flex justify-content-between">
                      <small><strong>#{{ $order->id }}</strong> · {{ $order->created_at->format('H:i') }}</small>
                      <small class="text-muted">Rp {{ number_format($order->total, 0, ',', '.') }}</small>
                    </div>
                    <div style="font-size: 12px; color: #666;">
                      @foreach($order->items->take(3) as $item)
                        {{ $item->product->name ?? '?' }} ×{{ $item->quantity }}@if(!$loop->last), @endif
                      @endforeach
                      @if($order->items->count() > 3)
                        <span class="text-muted">... +{{ $order->items->count() - 3 }} lagi</span>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>

              {{-- Form Pembayaran --}}
              @if($table->ready_to_bill || true)
                <form action="{{ route('admin.tables.active.pay', $table) }}" method="POST"
                      onsubmit="return confirm('Konfirmasi pembayaran Meja {{ $table->number }}?\nTotal: Rp {{ number_format($table->total_amount, 0, ',', '.') }}\n\nSetelah dibayar, tracking customer akan kosong.')">
                  @csrf
                  <div class="form-group mb-2">
                    <label style="font-size: 13px; font-weight: 600;">Metode Pembayaran:</label>
                    <select name="payment_method" class="form-control form-control-sm" required>
                      <option value="cash">💵 Cash</option>
                      <option value="qris">📱 QRIS</option>
                      <option value="debit">💳 Debit</option>
                      <option value="credit">💳 Credit Card</option>
                      <option value="transfer">🏦 Transfer Bank</option>
                    </select>
                  </div>

                  <button type="submit" class="btn btn-success btn-block">
                    <i class="fas fa-money-bill-wave"></i>
                    Selesaikan & Bayar Rp {{ number_format($table->total_amount, 0, ',', '.') }}
                  </button>
                </form>

                <a href="{{ route('admin.tables.active.show', $table) }}"
                   class="btn btn-outline-secondary btn-block btn-sm mt-2">
                  <i class="fas fa-eye"></i> Lihat Detail
                </a>
              @endif
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>

<script>
  // Auto-refresh tiap 15 detik
  setTimeout(() => location.reload(), 15000);
</script>
@endsection
