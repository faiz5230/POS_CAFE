{{-- Satu tiket item di layar dapur. Variabel: $item (OrderItem), $mode (pending|preparing|ready) --}}
@php
    $table = $item->order->table->name ?? ($item->order->table->code ?? 'Bawa pulang');
    $since = match ($mode) { 'pending' => $item->created_at, 'preparing' => $item->kitchen_started_at, default => $item->kitchen_ready_at } ?? $item->created_at;
    $mins = (int) $since->diffInMinutes(now());
    $late = $mode !== 'ready' && $mins >= 15;
@endphp
<article class="ticket {{ $late ? 'is-late' : '' }}">
    <div class="ticket-top">
        <span class="ticket-table">{{ $table }}</span>
        <span class="ticket-time">{{ $mins < 1 ? 'baru' : $mins . ' mnt' }}</span>
    </div>
    <div class="ticket-item">
        <b>{{ $item->quantity }}×</b>
        <span>{{ $item->product->name ?? 'Produk' }}</span>
    </div>
    <div class="ticket-meta">
        @if($item->product?->category)<span class="badge badge-secondary">{{ $item->product->category->name }}</span>@endif
        <span class="text-muted">Pesanan #{{ $item->order->id }}</span>
    </div>
    @if($item->notes)
        <div class="ticket-note"><i class="fas fa-pen"></i> {{ $item->notes }}</div>
    @endif
    <div class="ticket-actions">
        @if($mode === 'pending')
            <form action="{{ route('kitchen.items.start', $item) }}" method="POST">@csrf<button class="btn btn-dark btn-block"><i class="fas fa-fire mr-1"></i> Mulai buat</button></form>
            <form action="{{ route('kitchen.items.cancel', $item) }}" method="POST" onsubmit="return confirm('Batalkan item ini?')">@csrf<button class="btn btn-light" title="Batalkan"><i class="fas fa-xmark"></i></button></form>
        @elseif($mode === 'preparing')
            <form action="{{ route('kitchen.items.ready', $item) }}" method="POST">@csrf<button class="btn btn-primary btn-block"><i class="fas fa-check mr-1"></i> Tandai siap</button></form>
        @else
            <form action="{{ route('kitchen.items.served', $item) }}" method="POST">@csrf<button class="btn btn-success btn-block"><i class="fas fa-person-walking mr-1"></i> Sudah diantar</button></form>
        @endif
    </div>
</article>
