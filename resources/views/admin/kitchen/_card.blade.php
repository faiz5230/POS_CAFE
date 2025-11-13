@php
  $waitMin = $order->created_at->diffInMinutes(now());
  $urgent = $waitMin > 15;
@endphp

<div class="order-card {{ $urgent ? 'urgent' : '' }}">
  <div class="meta">
    <div>
      <strong>#{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</strong>
      @if($order->table)
        · <span class="badge badge-dark">{{ $order->table->name }}</span>
      @endif
    </div>
    <div class="wait-time {{ $urgent ? 'hot' : '' }}">
      {{ $waitMin }} mnt
    </div>
  </div>

  <div class="items">
    @foreach($order->items as $item)
      <div class="item">
        <strong>{{ $item->quantity }}×</strong> {{ $item->product->name }}
        @if($item->notes)
          <div class="note">📝 {{ $item->notes }}</div>
        @endif
      </div>
    @endforeach
  </div>

  <div class="actions">
    @if($action === 'start')
      <form action="{{ route('kitchen.start', $order) }}" method="POST">
        @csrf
        <button class="btn btn-primary btn-sm"><i class="fas fa-play"></i> Mulai Masak</button>
      </form>
    @elseif($action === 'ready')
      <form action="{{ route('kitchen.ready', $order) }}" method="POST">
        @csrf
        <button class="btn btn-success btn-sm"><i class="fas fa-check"></i> Siap Antar</button>
      </form>
    @elseif($action === 'served')
      <form action="{{ route('kitchen.served', $order) }}" method="POST">
        @csrf
        <button class="btn btn-secondary btn-sm"><i class="fas fa-check-double"></i> Sudah Diantar</button>
      </form>
    @endif
  </div>
</div>
