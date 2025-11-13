{{-- 
  Partial: render satu item card di kitchen display
  Variables: $item (OrderItem), $mode ('pending', 'preparing', 'ready')
--}}

@php
  $borderColor = match($mode) {
    'pending'   => 'warning',
    'preparing' => 'info',
    'ready'     => 'success',
  };
  $tableNumber = $item->order->table->number ?? '?';
  $orderNumber = '#' . $item->order->id;
@endphp

<div class="card mb-2 border-{{ $borderColor }}" style="border-width: 2px;">
  <div class="card-body p-3">
    {{-- Header item --}}
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div>
        <strong style="font-size: 18px;">
          {{ $item->product->name ?? 'Produk' }}
        </strong>
        <span class="badge badge-secondary ml-1">x{{ $item->quantity }}</span>
        @if($item->product->category)
          <span class="badge"
                style="background: {{ $item->product->category->color ?? '#6c757d' }}; color: white;">
            {{ $item->product->category->icon ?? '' }} {{ $item->product->category->name }}
          </span>
        @endif
      </div>
      <div class="text-right">
        <div style="font-size: 20px; font-weight: bold;">
          🪑 Meja {{ $tableNumber }}
        </div>
        <small class="text-muted">{{ $orderNumber }}</small>
      </div>
    </div>

    {{-- Catatan --}}
    @if($item->notes)
      <div class="alert alert-warning py-1 px-2 mb-2" style="font-size: 13px;">
        📝 {{ $item->notes }}
      </div>
    @endif

    {{-- Timing info --}}
    <div class="text-muted mb-2" style="font-size: 12px;">
      @if($mode === 'pending')
        Masuk: {{ $item->created_at->diffForHumans() }}
      @elseif($mode === 'preparing')
        Dimulai: {{ $item->kitchen_started_at?->diffForHumans() ?? '-' }}
      @elseif($mode === 'ready')
        Selesai: {{ $item->kitchen_ready_at?->diffForHumans() ?? '-' }}
      @endif
    </div>

    {{-- Tombol Aksi --}}
    <div class="d-flex gap-1" style="gap: 4px;">
      @if($mode === 'pending')
        <form action="{{ route('kitchen.items.start', $item) }}" method="POST" class="flex-grow-1 m-0">
          @csrf
          <button type="submit" class="btn btn-info btn-block btn-sm">
            <i class="fas fa-fire"></i> Mulai Masak
          </button>
        </form>
        <form action="{{ route('kitchen.items.cancel', $item) }}" method="POST" class="m-0"
              onsubmit="return confirm('Cancel item ini?')">
          @csrf
          <button type="submit" class="btn btn-outline-danger btn-sm" title="Cancel">
            <i class="fas fa-times"></i>
          </button>
        </form>

      @elseif($mode === 'preparing')
        <form action="{{ route('kitchen.items.ready', $item) }}" method="POST" class="flex-grow-1 m-0">
          @csrf
          <button type="submit" class="btn btn-success btn-block btn-sm">
            <i class="fas fa-check"></i> Tandai Siap
          </button>
        </form>

      @elseif($mode === 'ready')
        <form action="{{ route('kitchen.items.served', $item) }}" method="POST" class="flex-grow-1 m-0">
          @csrf
          <button type="submit" class="btn btn-primary btn-block btn-sm">
            <i class="fas fa-utensils"></i> Sudah Diantar
          </button>
        </form>
      @endif
    </div>
  </div>
</div>
