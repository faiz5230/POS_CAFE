@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📊 Closing Harian</h1>
      <small class="text-muted">Tutup buku transaksi shift Anda</small>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      {{ session('success') }}
      <button class="close" data-dismiss="alert">&times;</button>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  {{-- Summary belum di-close --}}
  <div class="card mb-4 border-warning" style="border-width: 2px;">
    <div class="card-header bg-warning text-dark">
      <h4 class="m-0">⏳ Transaksi Belum Di-Close</h4>
    </div>
    <div class="card-body">
      @if($unclosedSummary['total_orders'] === 0)
        <div class="text-center py-3">
          <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
          <h5>Semua transaksi hari ini sudah di-close</h5>
          <p class="text-muted">Tidak perlu submit closing baru saat ini.</p>
        </div>
      @else
        <div class="row text-center">
          <div class="col-md-3 col-6 mb-2">
            <small class="text-muted">Jumlah Transaksi</small>
            <h2>{{ $unclosedSummary['total_orders'] }}</h2>
          </div>
          <div class="col-md-3 col-6 mb-2">
            <small class="text-muted">Total Penjualan</small>
            <h2 class="text-primary">Rp {{ number_format($unclosedSummary['total_amount'], 0, ',', '.') }}</h2>
          </div>
          <div class="col-md-6 mb-2">
            <small class="text-muted">Metode Pembayaran</small>
            <div style="font-size: 14px;">
              @forelse($unclosedSummary['payment_breakdown'] as $method => $amount)
                <span class="badge badge-info" style="font-size:12px; margin: 2px;">
                  {{ strtoupper($method) }}: Rp {{ number_format($amount, 0, ',', '.') }}
                </span>
              @empty
                <em>—</em>
              @endforelse
            </div>
          </div>
        </div>
        <hr>
        @php
            $todayClosing = \App\Models\DailyClosing::where('cashier_id', auth()->id())
                ->whereDate('closing_date', today())
                ->whereIn('status', ['pending', 'approved', 'approved_with_notes'])
                ->first();
        @endphp
        @if($todayClosing)
            <div class="alert alert-info text-center mb-0">
                <i class="fas fa-info-circle"></i>
                Anda sudah submit closing hari ini.
                <a href="{{ route('admin.closing.show', $todayClosing) }}">Lihat detail</a>
            </div>
        @else
            <a href="{{ route('admin.closing.create') }}" class="btn btn-success btn-lg btn-block">
              <i class="fas fa-money-bill-wave"></i> Submit Closing Sekarang
            </a>
        @endif
      @endif
    </div>
  </div>

  {{-- History closings --}}
  <div class="card">
    <div class="card-header">
      <h5 class="m-0">📜 Riwayat Closing Anda</h5>
    </div>
    <div class="card-body p-0">
      @if($closings->isEmpty())
        <p class="text-muted text-center py-4">Belum ada closing.</p>
      @else
        <table class="table table-hover m-0">
          <thead class="thead-light">
            <tr>
              <th>Tanggal</th>
              <th>Trx</th>
              <th class="text-right">Total</th>
              <th class="text-right">Cash Selisih</th>
              <th class="text-center">Status</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($closings as $c)
              <tr>
                <td>
                  <strong>{{ $c->closing_date->format('d M Y') }}</strong>
                  <br><small class="text-muted">{{ $c->created_at->format('H:i') }}</small>
                </td>
                <td>{{ $c->total_orders_count }}</td>
                <td class="text-right">Rp {{ number_format($c->total_amount, 0, ',', '.') }}</td>
                <td class="text-right">
                  @if($c->cash_difference == 0)
                    <span class="text-success">Rp 0</span>
                  @elseif($c->cash_difference > 0)
                    <span class="text-info">+Rp {{ number_format($c->cash_difference, 0, ',', '.') }}</span>
                  @else
                    <span class="text-danger">-Rp {{ number_format(abs($c->cash_difference), 0, ',', '.') }}</span>
                  @endif
                </td>
                <td class="text-center">
                  <span class="badge" style="background:{{ $c->statusColor() }}; color:#fff; padding: 5px 10px;">
                    {{ $c->statusLabel() }}
                  </span>
                </td>
                <td class="text-center">
                  <a href="{{ route('admin.closing.show', $c) }}" class="btn btn-sm btn-info">
                    <i class="fas fa-eye"></i>
                  </a>
                </td>
              </tr>
              @if($c->isRejected() && $c->admin_notes)
                <tr>
                  <td colspan="6" class="bg-danger text-white" style="font-size:12px;">
                    <strong>❌ Reason:</strong> {{ $c->admin_notes }}
                  </td>
                </tr>
              @endif
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>

  <div class="mt-3">{{ $closings->links() }}</div>
</div>
@endsection
