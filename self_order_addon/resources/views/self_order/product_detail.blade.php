@extends('self_order.layout')
@section('title', $product->name)

@section('content')

<form action="{{ route('self_order.add', $table->qr_token) }}" method="POST">
  @csrf
  <input type="hidden" name="product_id" value="{{ $product->id }}">

  {{-- Gambar --}}
  <div class="mb-3 text-center">
    @if($product->image)
      <img src="{{ asset('storage/' . $product->image) }}"
           style="width:100%; max-height:300px; object-fit:cover; border-radius:12px;">
    @else
      <div style="width:100%; height:200px; background:#e0e0e0; border-radius:12px;
                  display:flex; align-items:center; justify-content:center; color:#999;">
        <i class="fas fa-utensils fa-4x"></i>
      </div>
    @endif
  </div>

  {{-- Info --}}
  <h3 class="mb-2">{{ $product->name }}</h3>
  <h4 style="color: var(--brand); font-weight: 700;">
    Rp {{ number_format($product->price, 0, ',', '.') }}
  </h4>

  @if($product->description)
    <p class="text-muted" style="line-height: 1.6;">{{ $product->description }}</p>
  @endif

  <hr>

  {{-- Catatan khusus --}}
  <div class="form-group">
    <label style="font-weight:600;">
      <i class="fas fa-sticky-note mr-1"></i> Catatan Khusus (opsional)
    </label>
    <textarea name="notes" rows="3" class="form-control" maxlength="500"
              placeholder="Contoh: less ice, tidak pedas, tambah sambal..."></textarea>
    <small class="form-text text-muted">Sampaikan preferensi Anda ke dapur.</small>
  </div>

  {{-- Qty picker --}}
  <div class="form-group">
    <label style="font-weight:600;">Jumlah</label>
    <div class="d-flex align-items-center">
      <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
      <input type="number" name="quantity" id="quantity" value="1" min="1" max="{{ $product->quantity }}"
             class="form-control mx-3 qty-value" style="max-width:80px; text-align:center; font-weight:700;">
      <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
    </div>
    <small class="form-text text-muted">Stok tersedia: {{ $product->quantity }}</small>
  </div>

  {{-- Submit --}}
  <div style="position: fixed; bottom: 20px; left: 16px; right: 16px; max-width: 568px; margin: 0 auto;">
    <button type="submit" class="btn btn-brand btn-block" style="padding: 14px;">
      <i class="fas fa-cart-plus mr-2"></i>
      Tambah ke Keranjang — Rp <span id="total-preview">{{ number_format($product->price, 0, ',', '.') }}</span>
    </button>
  </div>
</form>

@push('scripts')
<script>
  const unitPrice = {{ $product->price }};
  const maxQty = {{ $product->quantity }};

  function changeQty(delta) {
    const input = document.getElementById('quantity');
    let v = parseInt(input.value) + delta;
    if (v < 1) v = 1;
    if (v > maxQty) v = maxQty;
    input.value = v;
    updateTotal();
  }

  document.getElementById('quantity').addEventListener('input', updateTotal);

  function updateTotal() {
    const qty = parseInt(document.getElementById('quantity').value) || 1;
    const total = unitPrice * qty;
    document.getElementById('total-preview').textContent =
      total.toLocaleString('id-ID');
  }
</script>
@endpush

@endsection
