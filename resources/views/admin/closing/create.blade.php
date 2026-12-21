@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 800px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0">💰 Submit Closing Harian</h1>
    <a href="{{ route('admin.closing.index') }}" class="btn btn-secondary">← Batal</a>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  {{-- Summary Card --}}
  <div class="card mb-3">
    <div class="card-header bg-primary text-white">
      <h5 class="m-0">📋 Ringkasan Transaksi (yang belum di-close)</h5>
    </div>
    <div class="card-body">
      <div class="row text-center mb-3">
        <div class="col-md-6 mb-2">
          <small class="text-muted">Jumlah Transaksi</small>
          <h2>{{ $summary['total_orders'] }}</h2>
        </div>
        <div class="col-md-6 mb-2">
          <small class="text-muted">Total Penjualan (Sistem)</small>
          <h2 class="text-primary">Rp {{ number_format($summary['total_amount'], 0, ',', '.') }}</h2>
        </div>
      </div>

      <hr>

      {{-- Breakdown per metode bayar --}}
      <h6>💳 Per Metode Pembayaran</h6>
      <table class="table table-sm">
        <thead class="thead-light">
          <tr>
            <th>Metode</th>
            <th class="text-right">Jumlah</th>
          </tr>
        </thead>
        <tbody>
          @foreach($summary['payment_breakdown'] as $method => $amount)
            <tr class="{{ $method === 'cash' ? 'table-warning' : '' }}">
              <td>
                @switch($method)
                  @case('cash') 💵 Cash @break
                  @case('qris') 📱 QRIS @break
                  @case('debit') 💳 Debit @break
                  @case('credit') 💳 Credit Card @break
                  @case('transfer') 🏦 Transfer Bank @break
                  @default {{ $method }}
                @endswitch
              </td>
              <td class="text-right">
                <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>

      {{-- Breakdown per kategori --}}
      @if(!empty($summary['category_breakdown']))
        <h6 class="mt-3">📊 Per Kategori</h6>
        <table class="table table-sm">
          <thead class="thead-light">
            <tr>
              <th>Kategori</th>
              <th class="text-right">Jumlah</th>
            </tr>
          </thead>
          <tbody>
            @foreach($summary['category_breakdown'] as $cat => $amount)
              <tr>
                <td>{{ $cat }}</td>
                <td class="text-right">Rp {{ number_format($amount, 0, ',', '.') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>

  {{-- Form Cash Count --}}
  <form action="{{ route('admin.closing.store') }}" method="POST">
    @csrf
    <div class="card mb-3 border-warning" style="border-width: 2px;">
      <div class="card-header bg-warning text-dark">
        <h5 class="m-0">💵 Hitung Fisik Uang Cash</h5>
      </div>
      <div class="card-body">
        <p class="text-muted">
          Hitung total uang cash di laci kas Anda saat ini, lalu input nominalnya.
          System akan bandingkan dengan total cash dari transaksi.
        </p>

        <div class="row">
          <div class="col-md-6">
            <label>Cash Expected (dari sistem):</label>
            <input type="text" class="form-control"
                   value="Rp {{ number_format($summary['payment_breakdown']['cash'] ?? 0, 0, ',', '.') }}"
                   readonly disabled>
          </div>
          <div class="col-md-6">
            <label>Cash Counted (yang Anda hitung): <span class="text-danger">*</span></label>
            <input type="number" name="cash_counted" id="cash_counted"
                   class="form-control form-control-lg"
                   placeholder="Masukkan total cash fisik..."
                   min="0" step="1" required
                   value="{{ old('cash_counted', $summary['payment_breakdown']['cash'] ?? 0) }}">
          </div>
        </div>

        <div class="mt-3 p-2" id="diffDisplay" style="display:none; border-radius:8px; text-align:center;">
          <strong>Selisih: <span id="diffAmount"></span></strong>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <label>Catatan (opsional):</label>
        <textarea name="cashier_notes" class="form-control" rows="3"
                  placeholder="Misalnya: Customer batal pesanan #45, ada tip Rp 20.000 dari customer, dll">{{ old('cashier_notes') }}</textarea>
      </div>
    </div>

    <button type="submit" class="btn btn-success btn-lg btn-block">
      <i class="fas fa-paper-plane"></i> Submit Closing untuk Approval Admin
    </button>
  </form>
</div>

<script>
  const cashExpected = {{ $summary['payment_breakdown']['cash'] ?? 0 }};
  const counter = document.getElementById('cash_counted');
  const diffDisplay = document.getElementById('diffDisplay');
  const diffAmount = document.getElementById('diffAmount');

  function updateDiff() {
    const counted = parseFloat(counter.value) || 0;
    const diff = counted - cashExpected;

    if (diff === 0) {
      diffDisplay.style.background = '#d4edda';
      diffDisplay.style.color = '#155724';
      diffAmount.textContent = 'Rp 0 — Sesuai ✓';
    } else if (diff > 0) {
      diffDisplay.style.background = '#cfe2ff';
      diffDisplay.style.color = '#084298';
      diffAmount.textContent = '+Rp ' + diff.toLocaleString('id-ID') + ' (kelebihan)';
    } else {
      diffDisplay.style.background = '#f8d7da';
      diffDisplay.style.color = '#842029';
      diffAmount.textContent = '-Rp ' + Math.abs(diff).toLocaleString('id-ID') + ' (kurang)';
    }
    diffDisplay.style.display = 'block';
  }

  counter.addEventListener('input', updateDiff);
  updateDiff();
</script>
@endsection
