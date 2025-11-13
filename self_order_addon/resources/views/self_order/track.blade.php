@extends('self_order.layout')
@section('title', 'Status Pesanan')

@section('content')

<div class="text-center mb-4">
  <div style="font-size: 60px;">
    @switch($order->kitchen_status)
      @case('pending') ⏳ @break
      @case('preparing') 👨‍🍳 @break
      @case('ready') ✅ @break
      @case('served') 🍽️ @break
      @case('cancelled') ❌ @break
    @endswitch
  </div>
  <h3 id="status-title">
    @switch($order->kitchen_status)
      @case('pending') Pesanan Diterima @break
      @case('preparing') Sedang Dimasak @break
      @case('ready') Siap Diantar! @break
      @case('served') Sudah Diantar @break
      @case('cancelled') Pesanan Dibatalkan @break
    @endswitch
  </h3>
  <p class="text-muted" id="status-desc">
    @switch($order->kitchen_status)
      @case('pending') Pesanan Anda sudah masuk ke dapur. Sabar ya! @break
      @case('preparing') Koki sedang menyiapkan pesanan Anda. @break
      @case('ready') Pesanan segera diantar ke meja Anda. @break
      @case('served') Silakan nikmati makanan Anda 🍽️ @break
      @case('cancelled') Mohon maaf, pesanan tidak dapat diproses. Tanyakan ke kasir. @break
    @endswitch
  </p>
</div>

{{-- Progress indicator --}}
<div class="card mb-3" style="border: none; box-shadow: 0 1px 4px rgba(0,0,0,0.06); border-radius: 12px;">
  <div class="card-body">
    @php
      $steps = [
        'pending' => ['label' => 'Diterima', 'icon' => 'fa-check-circle'],
        'preparing' => ['label' => 'Dimasak', 'icon' => 'fa-utensils'],
        'ready' => ['label' => 'Siap', 'icon' => 'fa-bell'],
        'served' => ['label' => 'Diantar', 'icon' => 'fa-check-double'],
      ];
      $stepOrder = ['pending', 'preparing', 'ready', 'served'];
      $currentStep = array_search($order->kitchen_status, $stepOrder);
    @endphp

    <div class="d-flex justify-content-between align-items-center" id="progress-bar">
      @foreach($stepOrder as $i => $s)
        @php $active = $i <= $currentStep && $order->kitchen_status !== 'cancelled'; @endphp
        <div class="text-center flex-fill">
          <div style="width: 40px; height: 40px; border-radius: 50%; margin: 0 auto;
                      background: {{ $active ? 'var(--brand)' : '#ddd' }};
                      color: #fff; display:flex; align-items:center; justify-content:center;">
            <i class="fas {{ $steps[$s]['icon'] }}"></i>
          </div>
          <small class="d-block mt-1" style="color: {{ $active ? 'var(--brand)' : '#999' }}; font-weight: 600;">
            {{ $steps[$s]['label'] }}
          </small>
        </div>
        @if($i < count($stepOrder) - 1)
          <div style="height: 3px; flex: 0.5; background: {{ $i < $currentStep ? 'var(--brand)' : '#ddd' }}; margin-top: -18px;"></div>
        @endif
      @endforeach
    </div>
  </div>
</div>

{{-- Order summary --}}
<div class="card" style="border: none; box-shadow: 0 1px 4px rgba(0,0,0,0.06); border-radius: 12px;">
  <div class="card-body">
    <h6 class="text-muted mb-3">
      <i class="fas fa-receipt mr-1"></i> Pesanan #{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
    </h6>

    @foreach($order->items as $item)
      <div class="d-flex justify-content-between py-2" style="border-bottom: 1px solid #f0f0f0;">
        <div>
          <div style="font-weight: 600;">{{ $item->quantity }}× {{ $item->product->name }}</div>
          @if($item->notes)
            <small style="color: #ff6d00;"><i class="fas fa-sticky-note"></i> {{ $item->notes }}</small>
          @endif
        </div>
        <div style="font-weight: 600;">
          Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
        </div>
      </div>
    @endforeach

    <div class="d-flex justify-content-between pt-3" style="font-size: 18px; font-weight: 700;">
      <span>Total</span>
      <span style="color: var(--brand);">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
    </div>
  </div>
</div>

<div class="alert alert-warning mt-3" style="font-size: 13px;">
  <i class="fas fa-cash-register mr-1"></i>
  <strong>Pembayaran:</strong> silakan bayar ke kasir setelah selesai makan. Tunjukkan halaman ini ke kasir.
</div>

<div class="text-center mt-4">
  <a href="{{ route('self_order.menu', $table->qr_token) }}" class="btn btn-outline-brand">
    <i class="fas fa-plus mr-1"></i> Tambah Pesanan Lagi
  </a>
</div>

@push('scripts')
<script>
// Auto-refresh status tiap 10 detik
setInterval(function() {
  fetch("{{ route('self_order.track.status', [$table->qr_token, $order->id]) }}")
    .then(r => r.json())
    .then(data => {
      // Kalau status berubah, reload halaman untuk update UI
      if (data.kitchen_status !== "{{ $order->kitchen_status }}") {
        location.reload();
      }
    })
    .catch(() => {});
}, 10000);
</script>
@endpush

@endsection
