@extends('layouts.app')

@section('content')
<div class="container py-3" style="max-width: 900px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">Closing #{{ $closing->id }}</h1>
      <small class="text-muted">{{ $closing->closing_date->format('d F Y') }} · disubmit oleh {{ $closing->cashier->first_name ?? '?' }}</small>
    </div>
    <a href="{{ route('admin.closing.index') }}" class="btn btn-secondary">← Kembali</a>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  {{-- Status Card --}}
  <div class="card mb-3" style="border-left: 5px solid {{ $closing->statusColor() }}; border-width: 5px;">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="m-0" style="color: {{ $closing->statusColor() }};">
            {{ $closing->statusLabel() }}
          </h4>
          @if($closing->reviewer)
            <small class="text-muted">
              Direview oleh <strong>{{ $closing->reviewer->first_name }}</strong>
              · {{ $closing->reviewed_at->format('d M Y, H:i') }}
            </small>
          @endif
        </div>
        <div class="text-right">
          <small class="text-muted d-block">Disubmit</small>
          <strong>{{ $closing->created_at->format('d M Y, H:i') }}</strong>
        </div>
      </div>

      @if($closing->admin_notes)
        <div class="alert {{ $closing->isRejected() ? 'alert-danger' : 'alert-info' }} mt-3 mb-0">
          <strong>📝 Catatan Admin:</strong> {{ $closing->admin_notes }}
        </div>
      @endif
    </div>
  </div>

  {{-- Summary --}}
  <div class="row">
    <div class="col-md-6 mb-3">
      <div class="card">
        <div class="card-header">
          <h5 class="m-0">📋 Ringkasan</h5>
        </div>
        <div class="card-body">
          <table class="table table-sm m-0">
            <tr>
              <td>Jumlah Transaksi</td>
              <td class="text-right"><strong>{{ $closing->total_orders_count }}</strong></td>
            </tr>
            <tr>
              <td>Total Penjualan</td>
              <td class="text-right">
                <strong class="text-primary">Rp {{ number_format($closing->total_amount, 0, ',', '.') }}</strong>
              </td>
            </tr>
            <tr class="table-warning">
              <td>Cash Expected</td>
              <td class="text-right">Rp {{ number_format($closing->cash_expected, 0, ',', '.') }}</td>
            </tr>
            <tr class="table-warning">
              <td>Cash Counted (Fisik)</td>
              <td class="text-right">Rp {{ number_format($closing->cash_counted, 0, ',', '.') }}</td>
            </tr>
            <tr class="table-warning">
              <td><strong>Selisih</strong></td>
              <td class="text-right">
                @if($closing->cash_difference == 0)
                  <span class="badge badge-success">Rp 0 ✓</span>
                @elseif($closing->cash_difference > 0)
                  <span class="badge badge-info">+Rp {{ number_format($closing->cash_difference, 0, ',', '.') }}</span>
                @else
                  <span class="badge badge-danger">-Rp {{ number_format(abs($closing->cash_difference), 0, ',', '.') }}</span>
                @endif
              </td>
            </tr>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-6 mb-3">
      <div class="card">
        <div class="card-header">
          <h5 class="m-0">💳 Per Metode Bayar</h5>
        </div>
        <div class="card-body">
          <table class="table table-sm m-0">
            @foreach($closing->payment_breakdown ?? [] as $method => $amount)
              <tr>
                <td>{{ strtoupper($method) }}</td>
                <td class="text-right">
                  <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong>
                </td>
              </tr>
            @endforeach
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Per Category --}}
  @if(!empty($closing->category_breakdown))
    <div class="card mb-3">
      <div class="card-header">
        <h5 class="m-0">📊 Per Kategori</h5>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm m-0">
          @foreach($closing->category_breakdown as $cat => $amount)
            <tr>
              <td>{{ $cat }}</td>
              <td class="text-right" style="width:30%;">
                <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong>
              </td>
            </tr>
          @endforeach
        </table>
      </div>
    </div>
  @endif

  {{-- Catatan Kasir --}}
  @if($closing->cashier_notes)
    <div class="alert alert-secondary">
      <strong>📝 Catatan Kasir:</strong>
      <p class="mb-0 mt-1">{{ $closing->cashier_notes }}</p>
    </div>
  @endif

  {{-- Daftar Order Detail --}}
  <div class="card mb-3">
    <div class="card-header">
      <h5 class="m-0">📋 Daftar Pesanan ({{ $orders->count() }})</h5>
    </div>
    <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
      <table class="table table-sm m-0">
        <thead class="thead-light">
          <tr>
            <th>#</th>
            <th>Waktu</th>
            <th>Items</th>
            <th>Bayar</th>
            <th class="text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          @foreach($orders as $order)
            <tr>
              <td><strong>#{{ $order->id }}</strong></td>
              <td>{{ $order->created_at->format('H:i') }}</td>
              <td>
                <small>
                  @foreach($order->items->take(3) as $item)
                    {{ $item->product->name ?? '?' }}×{{ $item->quantity }}@if(!$loop->last), @endif
                  @endforeach
                  @if($order->items->count() > 3)
                    +{{ $order->items->count() - 3 }}
                  @endif
                </small>
              </td>
              <td><span class="badge badge-light">{{ strtoupper($order->payment_method ?? '?') }}</span></td>
              <td class="text-right"><strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  {{-- ADMIN APPROVAL ACTIONS --}}
  @if(auth()->user()->isAdmin() && $closing->isPending())
    <div class="card border-primary" style="border-width: 2px;">
      <div class="card-header bg-primary text-white">
        <h5 class="m-0">⚖️ Tindakan Admin</h5>
      </div>
      <div class="card-body">
        <ul class="nav nav-tabs mb-3" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" data-toggle="tab" href="#tab-approve">
              ✅ Approve
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#tab-reject">
              ❌ Reject
            </a>
          </li>
        </ul>

        <div class="tab-content">
          {{-- APPROVE --}}
          <div class="tab-pane fade show active" id="tab-approve">
            <form action="{{ route('admin.closing.approve', $closing) }}" method="POST"
                  onsubmit="return confirm('Setujui closing #{{ $closing->id }}?')">
              @csrf
              <div class="form-group">
                <label>Catatan (opsional — kalau ada catatan, status jadi "Approved with Notes"):</label>
                <textarea name="admin_notes" class="form-control" rows="3"
                          placeholder="Misalnya: Selisih cash kecil dari customer kembalian"></textarea>
              </div>
              <button type="submit" class="btn btn-success btn-block">
                <i class="fas fa-check"></i> Setujui Closing
              </button>
            </form>
          </div>

          {{-- REJECT --}}
          <div class="tab-pane fade" id="tab-reject">
            <form action="{{ route('admin.closing.reject', $closing) }}" method="POST"
                  onsubmit="return confirm('Tolak closing #{{ $closing->id }}? Kasir wajib resubmit.')">
              @csrf
              <div class="form-group">
                <label>
                  Alasan Reject <span class="text-danger">*</span>
                  <small class="text-muted">(wajib diisi)</small>
                </label>
                <textarea name="admin_notes" class="form-control" rows="3" required minlength="5"
                          placeholder="Jelaskan alasan reject supaya kasir bisa perbaiki..."></textarea>
              </div>
              <button type="submit" class="btn btn-danger btn-block">
                <i class="fas fa-times"></i> Tolak Closing
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif
</div>
@endsection
