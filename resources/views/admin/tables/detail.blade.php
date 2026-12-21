@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0">🪑 Meja {{ $table->number }} — Detail Pesanan</h1>
    <a href="{{ route('admin.tables.active.index') }}" class="btn btn-secondary">
      ← Kembali ke Daftar Meja
    </a>
  </div>

  @if($orders->isEmpty())
    <div class="alert alert-info">
      Tidak ada pesanan aktif di meja ini.
    </div>
  @else
    <div class="row">
      <div class="col-md-8">
        @foreach($orders as $order)
          <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
              <div>
                <h5 class="m-0">Pesanan #{{ $order->id }}</h5>
                <small class="text-muted">
                  ⏰ {{ $order->created_at->format('d M Y, H:i') }}
                  ({{ $order->created_at->diffForHumans() }})
                </small>
              </div>
              <h4 class="m-0 text-primary">
                Rp {{ number_format($order->total, 0, ',', '.') }}
              </h4>
            </div>
            <div class="card-body">
              <table class="table table-sm m-0">
                <thead>
                  <tr>
                    <th>Item</th>
                    <th>Kategori</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Harga</th>
                    <th class="text-center">Status Dapur</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($order->items as $item)
                    <tr>
                      <td>
                        <strong>{{ $item->product->name ?? '?' }}</strong>
                        @if($item->notes)
                          <br><small class="text-muted">📝 {{ $item->notes }}</small>
                        @endif
                      </td>
                      <td>
                        @if($item->product->category)
                          <span class="badge"
                                style="background: {{ $item->product->category->color ?? '#999' }}; color:#fff;">
                            {{ $item->product->category->icon }} {{ $item->product->category->name }}
                          </span>
                        @else
                          <span class="text-muted">-</span>
                        @endif
                      </td>
                      <td class="text-center">{{ $item->quantity }}</td>
                      <td class="text-right">
                        Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
                      </td>
                      <td class="text-center">
                        @switch($item->kitchen_status)
                          @case('pending')
                            <span class="badge badge-warning">⏳ Menunggu</span>
                            @break
                          @case('preparing')
                            <span class="badge badge-info">👨‍🍳 Dimasak</span>
                            @break
                          @case('ready')
                            <span class="badge badge-success">✅ Siap</span>
                            @break
                          @case('served')
                            <span class="badge badge-secondary">🍽️ Diantar</span>
                            @break
                          @case('cancelled')
                            <span class="badge badge-danger">❌ Cancel</span>
                            @break
                        @endswitch
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endforeach
      </div>

      {{-- Sidebar pembayaran --}}
      <div class="col-md-4">
        <div class="card border-success" style="border-width: 2px; position: sticky; top: 20px;">
          <div class="card-header bg-success text-white">
            <h5 class="m-0">💰 Konfirmasi Pembayaran</h5>
          </div>
          <div class="card-body">
            <div class="text-center mb-3">
              <small class="text-muted">Total Tagihan</small>
              <h2 class="text-success m-0">
                Rp {{ number_format($totalAmount, 0, ',', '.') }}
              </h2>
              <small class="text-muted">{{ $orders->count() }} pesanan · {{ $orders->sum(fn($o) => $o->items->count()) }} item</small>
            </div>

            <form action="{{ route('admin.tables.active.pay', $table) }}" method="POST"
                  onsubmit="return confirm('Konfirmasi pembayaran Meja {{ $table->number }}?\nTotal: Rp {{ number_format($totalAmount, 0, ',', '.') }}')">
              @csrf
              <div class="form-group">
                <label>Metode Pembayaran:</label>
                <select name="payment_method" class="form-control" required>
                  <option value="cash">💵 Cash</option>
                  <option value="qris">📱 QRIS</option>
                  <option value="debit">💳 Debit</option>
                  <option value="credit">💳 Credit Card</option>
                  <option value="transfer">🏦 Transfer Bank</option>
                </select>
              </div>
              <button type="submit" class="btn btn-success btn-block btn-lg">
                <i class="fas fa-check-circle"></i> Selesaikan Pembayaran
              </button>
            </form>

            <hr>
            <small class="text-muted">
              ℹ️ Setelah pembayaran dikonfirmasi, halaman tracking customer akan otomatis kosong dan meja siap untuk customer baru.
            </small>
          </div>
        </div>
      </div>
    </div>
  @endif
</div>
@endsection
