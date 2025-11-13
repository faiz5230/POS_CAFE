@extends('self_order.layout')
@section('title', 'Keranjang Saya')

@section('content')

@if($items->isEmpty())
  <div class="text-center py-5">
    <i class="fas fa-shopping-cart fa-4x mb-3" style="opacity:0.3;"></i>
    <h5 class="text-muted">Keranjang masih kosong</h5>
    <p class="text-muted">Silakan pilih menu terlebih dahulu.</p>
    <a href="{{ route('self_order.menu', $table->qr_token) }}" class="btn btn-brand mt-3">
      <i class="fas fa-utensils mr-2"></i> Lihat Menu
    </a>
  </div>
@else

  {{-- List items --}}
  @foreach($items as $item)
    <div class="menu-card" style="cursor: default;">
      @if($item->product->image)
        <img src="{{ asset('storage/' . $item->product->image) }}" class="menu-img">
      @else
        <div class="menu-img d-flex align-items-center justify-content-center" style="color:#bbb;">
          <i class="fas fa-utensils fa-2x"></i>
        </div>
      @endif

      <div class="menu-info">
        <div class="menu-name">{{ $item->product->name }}</div>
        @if($item->notes)
          <div style="font-size:12px; color:#ff6d00; margin:2px 0;">
            <i class="fas fa-sticky-note"></i> {{ $item->notes }}
          </div>
        @endif
        <div class="d-flex align-items-center justify-content-between mt-2">
          <div class="menu-price">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
          <div class="d-flex align-items-center">
            <form action="{{ route('self_order.cart.remove', [$table->qr_token, $item->id]) }}"
                  method="POST" style="margin:0;">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-sm text-danger" style="padding: 0 8px;">
                <i class="fas fa-trash"></i>
              </button>
            </form>

            <form action="{{ route('self_order.cart.update', [$table->qr_token, $item->id]) }}"
                  method="POST" style="margin:0; display:flex; align-items:center; gap: 6px;">
              @csrf
              @method('PATCH')
              <input type="number" name="quantity" value="{{ $item->quantity }}"
                     min="1" max="99"
                     style="width: 55px; text-align: center; border-radius: 8px; border: 1px solid #ccc; padding: 4px;"
                     onchange="this.form.submit()">
            </form>
          </div>
        </div>
      </div>
    </div>
  @endforeach

  {{-- Summary --}}
  <div class="card mt-3" style="border: none; box-shadow: 0 1px 4px rgba(0,0,0,0.06); border-radius: 12px;">
    <div class="card-body">
      <h6 class="mb-3 text-muted">Ringkasan Pesanan</h6>
      <div class="d-flex justify-content-between mb-2">
        <span>Subtotal</span>
        <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
      </div>
      @if($taxRate > 0)
        <div class="d-flex justify-content-between mb-2">
          <span>Pajak ({{ $taxRate }}%)</span>
          <span>Rp {{ number_format($tax, 0, ',', '.') }}</span>
        </div>
      @endif
      <hr>
      <div class="d-flex justify-content-between" style="font-size: 18px; font-weight: 700;">
        <span>Total</span>
        <span style="color: var(--brand);">Rp {{ number_format($total, 0, ',', '.') }}</span>
      </div>
    </div>
  </div>

  {{-- Info --}}
  <div class="alert alert-info mt-3" style="font-size: 13px;">
    <i class="fas fa-info-circle mr-1"></i>
    Setelah pesanan dikirim, silakan tunggu di meja. Pembayaran dilakukan di kasir setelah selesai makan.
  </div>

  {{-- Submit button --}}
  <form action="{{ route('self_order.submit', $table->qr_token) }}" method="POST" class="mt-3">
    @csrf
    <div style="position: fixed; bottom: 20px; left: 16px; right: 16px; max-width: 568px; margin: 0 auto;">
      <button type="submit" class="btn btn-brand btn-block" style="padding: 14px;"
              onclick="return confirm('Yakin ingin mengirim pesanan ke dapur?')">
        <i class="fas fa-paper-plane mr-2"></i>
        Kirim Pesanan ke Dapur
      </button>
    </div>
  </form>
@endif

@endsection
