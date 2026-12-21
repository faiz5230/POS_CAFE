@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📥 Pembelian dari Supplier</h1>
      <small class="text-muted">Pengadaan bahan dapur, peralatan, dan operasional</small>
    </div>
    <div class="dropdown">
      <button class="btn btn-primary dropdown-toggle" data-toggle="dropdown">
        <i class="fas fa-plus"></i> Pembelian Baru
      </button>
      <div class="dropdown-menu dropdown-menu-right">
        <a class="dropdown-item" href="{{ route('admin.purchases.create', ['mode' => 'predefined']) }}">
          📋 Dari Daftar Item (Recommended)
        </a>
        <a class="dropdown-item" href="{{ route('admin.purchases.create', ['mode' => 'manual']) }}">
          ✍️ Input Manual (Item Belum Terdaftar)
        </a>
        <a class="dropdown-item" href="{{ route('admin.purchases.create', ['mode' => 'invoice_upload']) }}">
          📷 Upload Foto Nota
        </a>
      </div>
    </div>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  @if($pendingCount > 0 && auth()->user()->isAdmin())
    <div class="alert alert-warning">
      ⏳ <strong>{{ $pendingCount }} pembelian</strong> menunggu approval Anda.
      <a href="?status=pending_approval" class="alert-link">Review →</a>
    </div>
  @endif

  <div class="card">
    <div class="card-header">
      <form method="GET" class="row align-items-end g-2">
        <div class="col-md-3">
          <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="🔍 Cari PO/supplier...">
        </div>
        <div class="col-md-2">
          <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">— Semua Status —</option>
            <option value="draft"            {{ request('status') == 'draft' ? 'selected' : '' }}>📝 Draft</option>
            <option value="pending_approval" {{ request('status') == 'pending_approval' ? 'selected' : '' }}>⏳ Pending</option>
            <option value="approved"         {{ request('status') == 'approved' ? 'selected' : '' }}>✅ Approved</option>
            <option value="rejected"         {{ request('status') == 'rejected' ? 'selected' : '' }}>❌ Rejected</option>
          </select>
        </div>
        <div class="col-md-2">
          <input type="date" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="col-md-2">
          <input type="date" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary">Filter</button>
          @if(request()->hasAny(['q', 'status', 'from', 'to']))
            <a href="{{ route('admin.purchases.index') }}" class="btn btn-link">Reset</a>
          @endif
        </div>
      </form>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover m-0">
        <thead class="thead-light">
          <tr>
            <th>No PO</th>
            <th>Tanggal</th>
            <th>Supplier</th>
            <th>Pembuat</th>
            <th class="text-right">Total</th>
            <th class="text-center">Status</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($purchases as $p)
            <tr>
              <td><strong>{{ $p->purchase_number }}</strong></td>
              <td>{{ $p->purchase_date->format('d M Y') }}</td>
              <td>{{ $p->supplier->name ?? '-' }}</td>
              <td><small>{{ $p->creator->first_name ?? '-' }}</small></td>
              <td class="text-right"><strong>Rp {{ number_format($p->total, 0, ',', '.') }}</strong></td>
              <td class="text-center">
                <span class="badge" style="background:{{ $p->statusColor() }}; color:#fff;">
                  {{ $p->statusLabel() }}
                </span>
              </td>
              <td class="text-center">
                <a href="{{ route('admin.purchases.show', $p) }}" class="btn btn-sm btn-info">
                  <i class="fas fa-eye"></i> Detail
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada pembelian.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $purchases->appends(request()->query())->links() }}</div>
</div>
@endsection
