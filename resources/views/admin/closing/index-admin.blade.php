@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📊 Closing Harian — Admin Panel</h1>
      <small class="text-muted">Approve / reject closing yang disubmit kasir</small>
    </div>
    @if($pendingCount > 0)
      <span class="badge badge-warning" style="font-size: 14px; padding: 8px 14px;">
        ⏳ {{ $pendingCount }} menunggu approval
      </span>
    @endif
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="card">
    <div class="card-body p-0">
      @if($closings->isEmpty())
        <p class="text-muted text-center py-4">Belum ada closing.</p>
      @else
        <table class="table table-hover m-0">
          <thead class="thead-light">
            <tr>
              <th>Tanggal</th>
              <th>Kasir</th>
              <th>Trx</th>
              <th class="text-right">Total</th>
              <th class="text-right">Selisih Cash</th>
              <th class="text-center">Status</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($closings as $c)
              <tr class="{{ $c->isPending() ? 'table-warning' : '' }}">
                <td>
                  <strong>{{ $c->closing_date->format('d M Y') }}</strong>
                  <br><small class="text-muted">{{ $c->created_at->format('H:i') }}</small>
                </td>
                <td>
                  <strong>{{ $c->cashier->first_name ?? '?' }}</strong>
                  <br><small class="text-muted">{{ $c->cashier->email ?? '' }}</small>
                </td>
                <td>{{ $c->total_orders_count }}</td>
                <td class="text-right">
                  <strong>Rp {{ number_format($c->total_amount, 0, ',', '.') }}</strong>
                </td>
                <td class="text-right">
                  @if($c->cash_difference == 0)
                    <span class="badge badge-success">Sesuai</span>
                  @elseif($c->cash_difference > 0)
                    <span class="badge badge-info">+Rp {{ number_format($c->cash_difference, 0, ',', '.') }}</span>
                  @else
                    <span class="badge badge-danger">-Rp {{ number_format(abs($c->cash_difference), 0, ',', '.') }}</span>
                  @endif
                </td>
                <td class="text-center">
                  <span class="badge" style="background:{{ $c->statusColor() }}; color:#fff; padding: 5px 10px;">
                    {{ $c->statusLabel() }}
                  </span>
                </td>
                <td class="text-center">
                  <a href="{{ route('admin.closing.show', $c) }}" class="btn btn-sm btn-{{ $c->isPending() ? 'primary' : 'info' }}">
                    @if($c->isPending())
                      <i class="fas fa-check-double"></i> Review
                    @else
                      <i class="fas fa-eye"></i> Lihat
                    @endif
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>

  <div class="mt-3">{{ $closings->links() }}</div>
</div>
@endsection
