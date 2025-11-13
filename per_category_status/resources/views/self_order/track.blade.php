@extends('self_order.layout')

@section('title', 'Status Pesanan')

@section('content')
<style>
  .track-wrap {
    max-width: 600px;
    margin: 0 auto;
    padding: 16px;
  }
  .order-header {
    background: linear-gradient(135deg, #1976D2, #42a5f5);
    color: #fff;
    padding: 20px;
    border-radius: 14px;
    margin-bottom: 16px;
    text-align: center;
    box-shadow: 0 4px 14px rgba(25, 118, 210, 0.3);
  }
  .order-header .meja-num {
    font-size: 32px;
    font-weight: 700;
    margin: 4px 0;
  }
  .order-header .order-id {
    font-size: 14px;
    opacity: 0.9;
  }

  .progress-summary {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
  }
  .progress-summary .label {
    font-size: 13px;
    color: #666;
    margin-bottom: 6px;
  }
  .progress-summary .progress {
    height: 12px;
    border-radius: 6px;
    background: #f0f0f0;
    overflow: hidden;
  }
  .progress-summary .progress-bar {
    background: linear-gradient(90deg, #4caf50, #66bb6a);
    transition: width 0.5s ease;
  }
  .progress-summary .pct {
    font-size: 12px;
    color: #666;
    margin-top: 4px;
    text-align: right;
  }

  .category-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 12px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
    border-left: 4px solid var(--cat-color, #ccc);
    transition: all 0.3s ease;
  }
  .category-card.status-served {
    opacity: 0.7;
  }
  .category-card .cat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
  }
  .category-card .cat-name {
    font-size: 17px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .category-card .cat-icon {
    font-size: 24px;
  }
  .status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .status-pending {
    background: #fff3cd;
    color: #856404;
  }
  .status-preparing {
    background: #cfe2ff;
    color: #084298;
    animation: pulse 1.5s infinite;
  }
  .status-ready {
    background: #d1e7dd;
    color: #0a3622;
  }
  .status-served {
    background: #e2e3e5;
    color: #41464b;
  }

  @keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
  }

  .item-list {
    list-style: none;
    padding: 0;
    margin: 0;
  }
  .item-list li {
    padding: 6px 0;
    border-bottom: 1px dashed #eee;
    display: flex;
    justify-content: space-between;
    font-size: 14px;
  }
  .item-list li:last-child {
    border-bottom: none;
  }
  .item-list .item-name {
    color: #333;
  }
  .item-list .item-status {
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 10px;
  }

  .timing {
    font-size: 11px;
    color: #999;
    margin-top: 8px;
  }

  .all-done-banner {
    background: linear-gradient(135deg, #4caf50, #66bb6a);
    color: #fff;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    margin-bottom: 16px;
    animation: bounceIn 0.6s ease;
  }
  .all-done-banner .icon {
    font-size: 48px;
    margin-bottom: 8px;
  }
  @keyframes bounceIn {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); opacity: 1; }
    100% { transform: scale(1); }
  }

  .live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #4caf50;
    font-size: 11px;
  }
  .live-indicator .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4caf50;
    animation: blink 1s infinite;
  }
  @keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
  }
</style>

<div class="track-wrap">
  {{-- Header Order --}}
  <div class="order-header">
    <div class="order-id">Pesanan {{ '#' . $order->id }}</div>
    <div class="meja-num">🪑 Meja {{ $order->table->number ?? '?' }}</div>
    <div class="live-indicator" style="color:#fff; opacity:0.9;">
      <span class="dot"></span> Update otomatis tiap 10 detik
    </div>
  </div>

  @php
    // Group items by category
    $groupedItems = $order->items
        ->reject(fn($i) => $i->kitchen_status === 'cancelled')
        ->groupBy(fn($i) => $i->product->category_id ?? 0);

    // Hitung agregat per kategori
    $categoryStatuses = [];
    foreach ($groupedItems as $catId => $items) {
        $cat = $items->first()->product->category;
        $statuses = $items->pluck('kitchen_status');

        if ($statuses->every(fn($s) => $s === 'served')) {
            $aggregateStatus = 'served';
        } elseif ($statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
            $aggregateStatus = 'ready';
        } elseif ($statuses->contains('preparing') || $statuses->contains('ready')) {
            $aggregateStatus = 'preparing';
        } else {
            $aggregateStatus = 'pending';
        }

        $categoryStatuses[$catId] = [
            'category'  => $cat,
            'items'     => $items,
            'status'    => $aggregateStatus,
        ];
    }

    $totalCats = count($categoryStatuses);
    $doneCats = collect($categoryStatuses)->where('status', 'served')->count();
    $readyCats = collect($categoryStatuses)->whereIn('status', ['ready', 'served'])->count();
    $progressPct = $totalCats > 0 ? round(($readyCats / $totalCats) * 100) : 0;

    $allReady = $totalCats > 0 && $readyCats === $totalCats;
    $allServed = $totalCats > 0 && $doneCats === $totalCats;

    $statusLabels = [
        'pending'   => '⏳ Menunggu',
        'preparing' => '👨‍🍳 Sedang Dimasak',
        'ready'     => '✅ Siap Diantar',
        'served'    => '🍽️ Sudah Diantar',
    ];
  @endphp

  {{-- Banner kalau semua sudah siap --}}
  @if($allServed)
    <div class="all-done-banner">
      <div class="icon">🎉</div>
      <div style="font-size: 18px; font-weight: 700;">Semua Pesanan Sudah Diantar!</div>
      <div style="font-size: 13px; opacity: 0.9; margin-top: 4px;">Selamat menikmati 😊</div>
    </div>
  @elseif($allReady)
    <div class="all-done-banner" style="background: linear-gradient(135deg, #f57c00, #ffa726);">
      <div class="icon">🔔</div>
      <div style="font-size: 18px; font-weight: 700;">Semua Pesanan Siap!</div>
      <div style="font-size: 13px; opacity: 0.9; margin-top: 4px;">Tunggu sebentar, akan segera diantar.</div>
    </div>
  @else
    {{-- Progress bar --}}
    <div class="progress-summary">
      <div class="label">Progress: {{ $readyCats }} dari {{ $totalCats }} kategori siap</div>
      <div class="progress">
        <div class="progress-bar" style="width: {{ $progressPct }}%;"></div>
      </div>
      <div class="pct">{{ $progressPct }}% selesai</div>
    </div>
  @endif

  {{-- Status per Kategori --}}
  @foreach($categoryStatuses as $catData)
    @php
      $cat = $catData['category'];
      $items = $catData['items'];
      $status = $catData['status'];
      $catColor = $cat->color ?? '#999';
      $catIcon = $cat->icon ?? '🍽️';
      $catName = $cat->name ?? 'Lainnya';

      // Timing info
      $startedAt = $items->whereNotNull('kitchen_started_at')->min('kitchen_started_at');
      $readyAt = $items->whereNotNull('kitchen_ready_at')->max('kitchen_ready_at');
    @endphp

    <div class="category-card status-{{ $status }}" style="--cat-color: {{ $catColor }};">
      <div class="cat-header">
        <div class="cat-name">
          <span class="cat-icon">{{ $catIcon }}</span>
          {{ strtoupper($catName) }}
        </div>
        <span class="status-badge status-{{ $status }}">
          {{ $statusLabels[$status] }}
        </span>
      </div>

      {{-- Daftar item --}}
      <ul class="item-list">
        @foreach($items as $item)
          <li>
            <span class="item-name">
              {{ $item->product->name }}
              <small style="color:#999;">x{{ $item->quantity }}</small>
            </span>
            <span class="item-status status-{{ $item->kitchen_status }}">
              {{ $statusLabels[$item->kitchen_status] ?? $item->kitchen_status }}
            </span>
          </li>
        @endforeach
      </ul>

      {{-- Timing per kategori --}}
      @if($status !== 'pending')
        <div class="timing">
          @if($status === 'preparing' && $startedAt)
            🔥 Mulai dimasak: {{ \Carbon\Carbon::parse($startedAt)->diffForHumans() }}
          @elseif($status === 'ready' && $readyAt)
            ✓ Siap sejak: {{ \Carbon\Carbon::parse($readyAt)->diffForHumans() }}
          @elseif($status === 'served')
            🍽️ Sudah diantar
          @endif
        </div>
      @endif
    </div>
  @endforeach

  {{-- Footer info --}}
  <div style="text-align:center; margin-top: 20px; color:#999; font-size:12px;">
    <p>Total: <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></p>
    <p>Waktu pesan: {{ $order->created_at->format('H:i') }}</p>
  </div>
</div>

<script>
  // Auto-refresh halaman tiap 10 detik
  setTimeout(() => location.reload(), 10000);

  // Bonus: notifikasi ketika status berubah
  @if($allReady && !$allServed)
    if ('Notification' in window && Notification.permission === 'default') {
      Notification.requestPermission();
    }
    if (Notification.permission === 'granted') {
      try {
        new Notification('Pesanan Anda Siap!', {
          body: 'Semua pesanan sudah siap diantar ke meja {{ $order->table->number ?? "?" }}',
          icon: '/favicon.ico'
        });
      } catch(e) {}
    }
  @endif
</script>
@endsection
