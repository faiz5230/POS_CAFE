@extends('self_order.layout')

@section('title', 'Status Pesanan')

@section('content')
<style>
  .track-wrap {
    max-width: 600px;
    margin: 0 auto;
    padding: 12px;
    padding-bottom: 80px;
  }

  /* Header meja */
  .table-header {
    background: linear-gradient(135deg, #3a2f28, #1d1714);
    color: #fff;
    padding: 20px;
    border-radius: 14px;
    margin-bottom: 16px;
    box-shadow: 0 4px 14px rgba(25, 118, 210, 0.3);
    position: relative;
  }
  .table-header h1 {
    font-size: 28px;
    margin: 0;
    font-weight: 700;
  }
  .table-header p {
    margin: 4px 0 0;
    opacity: 0.9;
    font-size: 13px;
  }
  .table-header .live-dot {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 10px;
    font-size: 12px;
  }
  .table-header .live-dot::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4caf50;
    animation: pulse 1.2s infinite;
    box-shadow: 0 0 8px #4caf50;
  }

  @keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
  }

  /* Empty state */
  .empty-state {
    background: #fff;
    border-radius: 14px;
    padding: 40px 20px;
    text-align: center;
    color: #666;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
  }
  .empty-state .icon {
    font-size: 60px;
    margin-bottom: 12px;
    opacity: 0.5;
  }
  .empty-state .btn-back {
    background: #1976D2;
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    margin-top: 16px;
    text-decoration: none;
    display: inline-block;
  }

  /* Order Card */
  .order-card {
    background: #fff;
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 14px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    overflow: hidden;
  }
  .order-card.is-completed {
    opacity: 0.65;
    background: #f8f9fa;
  }
  .order-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding-bottom: 12px;
    margin-bottom: 12px;
    border-bottom: 1px dashed #e0e0e0;
  }
  .order-card-header .order-id {
    font-size: 16px;
    font-weight: 700;
    color: #333;
  }
  .order-card-header .order-time {
    font-size: 12px;
    color: #999;
  }
  .order-card-header .order-total {
    font-size: 14px;
    font-weight: 600;
    color: #1976D2;
    text-align: right;
  }

  /* Progress bar mini per order */
  .order-progress {
    height: 6px;
    background: #f0f0f0;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 12px;
  }
  .order-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #f4a62a, #f7bf5c);
    transition: width 0.5s ease;
  }
  .order-progress-text {
    font-size: 11px;
    color: #999;
    margin-bottom: 12px;
    text-align: right;
  }

  /* Category row */
  .cat-row {
    background: #fafafa;
    border-radius: 10px;
    padding: 10px 12px;
    margin-bottom: 8px;
    border-left: 4px solid var(--cat-color, #ccc);
  }
  .cat-row-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
  }
  .cat-name {
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .cat-name .cat-icon {
    font-size: 18px;
  }
  .cat-items {
    font-size: 12px;
    color: #666;
    padding-left: 24px;
  }

  /* Status badges */
  .status-badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
  }
  .status-badge.status-pending {
    background: #fff3cd;
    color: #856404;
  }
  .status-badge.status-preparing {
    background: #cfe2ff;
    color: #084298;
    animation: pulse-bg 1.5s infinite;
  }
  .status-badge.status-ready {
    background: #d1e7dd;
    color: #0a3622;
  }
  .status-badge.status-served {
    background: #e2e3e5;
    color: #41464b;
  }

  @keyframes pulse-bg {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
  }

  /* All ready banner */
  .all-ready-banner {
    background: linear-gradient(135deg, #ff9800, #ffc107);
    color: #fff;
    padding: 18px;
    border-radius: 14px;
    text-align: center;
    margin-bottom: 14px;
    box-shadow: 0 4px 14px rgba(255, 152, 0, 0.3);
    animation: slideDown 0.4s ease;
  }
  .all-ready-banner .icon {
    font-size: 36px;
    margin-bottom: 4px;
  }
  .all-ready-banner h3 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
  }
  .all-ready-banner p {
    margin: 4px 0 0;
    font-size: 13px;
    opacity: 0.95;
  }

  @keyframes slideDown {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }

  /* Bottom buttons */
  .actions-bar {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: #fff;
    padding: 12px 16px;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
    display: flex;
    gap: 10px;
    z-index: 100;
  }
  .actions-bar .btn {
    flex: 1;
    padding: 12px;
    border-radius: 10px;
    font-weight: 600;
    text-align: center;
    text-decoration: none;
    border: none;
    font-size: 14px;
    cursor: pointer;
  }
  .btn-back {
    background: #f0f0f0;
    color: #333;
  }
  .btn-add-order {
    background: linear-gradient(135deg, #3a2f28, #1d1714);
    color: #fff;
  }

  /* Update indicator */
  .update-indicator {
    text-align: center;
    color: #999;
    font-size: 11px;
    margin: 8px 0;
  }
</style>

<div class="track-wrap">

  {{-- HEADER MEJA --}}
  <div class="table-header">
    <h1>🪑 Meja {{ $table->number ?? '?' }}</h1>
    <p>Status pesanan Anda</p>
    <div class="live-dot">Update otomatis tiap 8 detik</div>
  </div>

  @if($activeOrders->isEmpty())
    {{-- KOSONG: Belum ada pesanan --}}
    <div class="empty-state">
      <div class="icon">🍽️</div>
      <h4 style="margin-bottom: 8px;">Belum Ada Pesanan</h4>
      <p style="margin-bottom: 12px;">Anda belum memesan apapun di meja ini hari ini.</p>
      <a href="{{ route('self_order.menu', $qr_token) }}" class="btn-back">
        🍴 Pesan Sekarang
      </a>
    </div>
  @else

    {{-- HITUNG OVERALL STATUS --}}
    @php
      $totalCats = 0;
      $readyCats = 0;
      $allOrdersReady = true;
      $allOrdersServed = true;

      foreach ($activeOrders as $order) {
          $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
          if ($items->isEmpty()) continue;

          $grouped = $items->groupBy(fn($i) => $i->product->category_id ?? 0);
          foreach ($grouped as $catItems) {
              $totalCats++;
              $statuses = $catItems->pluck('kitchen_status');

              if ($statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
                  $readyCats++;
              }

              if (!$statuses->every(fn($s) => $s === 'served')) {
                  $allOrdersServed = false;
              }
              if (!$statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
                  $allOrdersReady = false;
              }
          }
      }

      $statusLabels = [
          'pending'   => '⏳ Menunggu',
          'preparing' => '👨‍🍳 Dimasak',
          'ready'     => '✅ Siap',
          'served'    => '🍽️ Diantar',
      ];
    @endphp

    {{-- BANNER kalau semua siap --}}
    @if($allOrdersReady && !$allOrdersServed)
      <div class="all-ready-banner">
        <div class="icon">🔔</div>
        <h3>Semua Pesanan Siap!</h3>
        <p>Pelayan akan segera mengantar ke meja Anda.</p>
      </div>
    @endif

    {{-- DAFTAR ORDER --}}
    @foreach($activeOrders as $order)
      @php
        $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
        $grouped = $items->groupBy(fn($i) => $i->product->category_id ?? 0);

        $orderTotalCats = $grouped->count();
        $orderReadyCats = 0;
        $orderAllServed = true;

        $catRows = collect();
        foreach ($grouped as $catId => $catItems) {
            $cat = $catItems->first()->product->category;
            $statuses = $catItems->pluck('kitchen_status');

            $catStatus = 'pending';
            if ($statuses->every(fn($s) => $s === 'served')) {
                $catStatus = 'served';
                $orderReadyCats++;
            } elseif ($statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
                $catStatus = 'ready';
                $orderReadyCats++;
            } elseif ($statuses->contains('preparing') || $statuses->contains('ready')) {
                $catStatus = 'preparing';
                $orderAllServed = false;
            } else {
                $orderAllServed = false;
            }

            if ($catStatus !== 'served') $orderAllServed = false;

            $catRows->push([
                'cat'    => $cat,
                'status' => $catStatus,
                'items'  => $catItems,
            ]);
        }

        $progressPct = $orderTotalCats > 0 ? round(($orderReadyCats / $orderTotalCats) * 100) : 0;
      @endphp

      <div class="order-card {{ $orderAllServed ? 'is-completed' : '' }}">
        {{-- Header order --}}
        <div class="order-card-header">
          <div>
            <div class="order-id">Pesanan #{{ $order->id }}</div>
            <div class="order-time">⏰ {{ $order->created_at->format('H:i') }} ({{ $order->created_at->diffForHumans() }})</div>
          </div>
          <div>
            <div class="order-total">Rp {{ number_format($order->total, 0, ',', '.') }}</div>
            @if($orderAllServed)
              <div style="font-size:11px; color:#4caf50; margin-top:4px;">
                ✓ Selesai
              </div>
            @endif
          </div>
        </div>

        {{-- Progress bar --}}
        @if(!$orderAllServed)
          <div class="order-progress">
            <div class="order-progress-bar" style="width: {{ $progressPct }}%;"></div>
          </div>
          <div class="order-progress-text">{{ $orderReadyCats }}/{{ $orderTotalCats }} kategori siap · {{ $progressPct }}%</div>
        @endif

        {{-- Per kategori --}}
        @foreach($catRows as $row)
          <div class="cat-row" style="--cat-color: {{ $row['cat']->color ?? '#999' }};">
            <div class="cat-row-head">
              <div class="cat-name">
                <span class="cat-icon">{{ $row['cat']->icon ?? '🍽️' }}</span>
                {{ $row['cat']->name ?? 'Lainnya' }}
              </div>
              <span class="status-badge status-{{ $row['status'] }}">
                {{ $statusLabels[$row['status']] }}
              </span>
            </div>
            <div class="cat-items">
              @foreach($row['items'] as $item)
                {{ $item->product->name }} <small style="color:#aaa;">×{{ $item->quantity }}</small>@if(!$loop->last), @endif
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    @endforeach

  @endif

  <div class="update-indicator" id="updateIndicator">
    Update terakhir: <span id="updateTime">{{ now()->format('H:i:s') }}</span>
  </div>
</div>

{{-- Action bar bawah --}}
<div class="actions-bar">
  <a href="{{ route('self_order.menu', $qr_token) }}" class="btn btn-back">
    ← Kembali ke Menu
  </a>
  <a href="{{ route('self_order.menu', $qr_token) }}" class="btn btn-add-order">
    + Pesan Lagi
  </a>
</div>

<script>
  // Auto refresh tiap 8 detik
  let refreshTimer = setTimeout(() => location.reload(), 8000);

  // Notifikasi browser kalau ada yang siap
  @if(isset($activeOrders) && $activeOrders->isNotEmpty())
    if ('Notification' in window && Notification.permission === 'default') {
      Notification.requestPermission();
    }
  @endif
</script>
@endsection
