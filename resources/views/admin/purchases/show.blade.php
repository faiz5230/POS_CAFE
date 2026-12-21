@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 1000px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">Pembelian {{ $purchase->purchase_number }}</h1>
      <small class="text-muted">{{ $purchase->purchase_date->format('d M Y') }} · oleh {{ $purchase->creator->first_name ?? '?' }}</small>
    </div>
    <a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary">← Kembali</a>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  {{-- Status banner --}}
  <div class="card mb-3" style="border-left: 5px solid {{ $purchase->statusColor() }};">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center">
        <h4 class="m-0" style="color: {{ $purchase->statusColor() }};">
          {{ $purchase->statusLabel() }}
        </h4>
        @if($purchase->approver)
          <small class="text-muted">
            Direview oleh <strong>{{ $purchase->approver->first_name }}</strong>
            · {{ $purchase->approved_at->format('d M H:i') }}
          </small>
        @endif
      </div>

      @if($purchase->rejection_reason)
        <div class="alert alert-danger mt-3 mb-0">
          <strong>❌ Alasan Reject:</strong> {{ $purchase->rejection_reason }}
        </div>
      @endif
    </div>
  </div>

  {{-- Header info --}}
  <div class="row">
    <div class="col-md-6 mb-3">
      <div class="card">
        <div class="card-header"><h5 class="m-0">Header</h5></div>
        <div class="card-body">
          <table class="table table-sm m-0">
            <tr><td>Supplier</td><td><strong>{{ $purchase->supplier->name ?? '-' }}</strong></td></tr>
            <tr><td>Tanggal</td><td>{{ $purchase->purchase_date->format('d M Y') }}</td></tr>
            <tr><td>No Nota</td><td>{{ $purchase->invoice_number ?: '-' }}</td></tr>
            <tr><td>Pembayaran</td><td>{{ strtoupper($purchase->payment_method ?? '-') }}</td></tr>
            <tr><td>Jatuh Tempo</td><td>{{ $purchase->due_date?->format('d M Y') ?? '-' }}</td></tr>
            <tr><td>Mode Input</td><td>{{ $purchase->input_mode }}</td></tr>
          </table>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-3">
      <div class="card">
        <div class="card-header"><h5 class="m-0">Total</h5></div>
        <div class="card-body">
          <table class="table table-sm m-0">
            <tr><td>Subtotal</td><td class="text-right">Rp {{ number_format($purchase->subtotal, 0, ',', '.') }}</td></tr>
            <tr><td>Diskon</td><td class="text-right">-Rp {{ number_format($purchase->discount, 0, ',', '.') }}</td></tr>
            <tr><td>Pajak</td><td class="text-right">+Rp {{ number_format($purchase->tax, 0, ',', '.') }}</td></tr>
            <tr class="bg-light">
              <td><strong>TOTAL</strong></td>
              <td class="text-right"><h4 class="m-0 text-primary">Rp {{ number_format($purchase->total, 0, ',', '.') }}</h4></td>
            </tr>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Invoice image --}}
  @if($purchase->invoice_image_path)
    <div class="card mb-3">
      <div class="card-header"><h5 class="m-0">📷 Foto Nota</h5></div>
      <div class="card-body text-center">
        <img src="{{ asset('storage/' . $purchase->invoice_image_path) }}"
             style="max-width: 100%; max-height: 500px;" class="img-thumbnail">
      </div>
    </div>
  @endif

  {{-- Items --}}
  <div class="card mb-3">
    <div class="card-header"><h5 class="m-0">Daftar Item</h5></div>
    <div class="card-body p-0">
      <table class="table m-0">
        <thead class="thead-light">
          <tr>
            <th>Item</th>
            <th>Satuan</th>
            <th class="text-right">Qty</th>
            <th class="text-right">Harga</th>
            <th class="text-right">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          @foreach($purchase->items as $i)
            <tr>
              <td>
                <strong>{{ $i->item_name }}</strong>
                @if($i->supplierItem)
                  <small class="text-muted d-block">{{ $i->supplierItem->code }} · stok aktif</small>
                @else
                  <small class="badge badge-warning">Manual entry</small>
                @endif
              </td>
              <td>{{ $i->unit }}</td>
              <td class="text-right">{{ rtrim(rtrim(number_format($i->quantity, 3, '.', ','), '0'), '.') }}</td>
              <td class="text-right">Rp {{ number_format($i->unit_price, 0, ',', '.') }}</td>
              <td class="text-right"><strong>Rp {{ number_format($i->subtotal, 0, ',', '.') }}</strong></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  @if($purchase->notes)
    <div class="alert alert-secondary"><strong>📝 Catatan:</strong> {{ $purchase->notes }}</div>
  @endif

  {{-- ADMIN APPROVAL ACTIONS --}}
  @if(auth()->user()->isAdmin() && $purchase->isPending())
    <div class="card border-primary mb-3" style="border-width: 2px;">
      <div class="card-header bg-primary text-white">
        <h5 class="m-0">⚖️ Tindakan Admin</h5>
      </div>
      <div class="card-body">
        <p class="text-muted">
          Approve = stok bahan akan auto-increase. Reject = pembuat bisa edit & resubmit.
        </p>

        <div class="row">
          <div class="col-md-6 mb-2">
            <form action="{{ route('admin.purchases.approve', $purchase) }}" method="POST"
                  onsubmit="return confirm('Setujui pembelian? Stok akan diperbarui.')">
              @csrf
              <button type="submit" class="btn btn-success btn-block btn-lg">
                <i class="fas fa-check"></i> Setujui & Update Stok
              </button>
            </form>
          </div>
          <div class="col-md-6 mb-2">
            <button type="button" class="btn btn-danger btn-block btn-lg"
                    onclick="document.getElementById('rejectForm').style.display='block'; this.style.display='none';">
              <i class="fas fa-times"></i> Tolak
            </button>
          </div>
        </div>

        <form id="rejectForm" action="{{ route('admin.purchases.reject', $purchase) }}" method="POST"
              style="display:none; margin-top:16px;">
          @csrf
          <div class="form-group">
            <label>Alasan Reject <span class="text-danger">*</span></label>
            <textarea name="rejection_reason" class="form-control" rows="3" required minlength="5"></textarea>
          </div>
          <button class="btn btn-danger btn-block">Submit Penolakan</button>
        </form>
      </div>
    </div>
  @endif

  {{-- Delete kalau draft --}}
  @if($purchase->status === 'draft' && $purchase->created_by === auth()->id())
    <form action="{{ route('admin.purchases.destroy', $purchase) }}" method="POST" onsubmit="return confirm('Hapus draft pembelian ini?')">
      @csrf @method('DELETE')
      <button class="btn btn-outline-danger">🗑️ Hapus Draft</button>
    </form>
  @endif
</div>
@endsection
