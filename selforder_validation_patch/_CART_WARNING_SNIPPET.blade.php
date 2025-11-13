{{-- ============================================================
PASTE BLOK INI di self_order/cart.blade.php
Lokasi: di paling atas section content, SEBELUM list cart items.

Cara cari lokasi: cari "$items" atau "@foreach($items" — paste di atasnya.
============================================================ --}}

@if(!empty($stockWarnings))
<div class="alert alert-warning border-warning" style="border-width: 2px;">
    <h5 class="alert-heading">⚠️ Stok Tidak Cukup untuk Beberapa Item</h5>
    <p class="mb-2">Berikut item yang stoknya bermasalah:</p>
    <ul class="mb-2">
        @foreach($stockWarnings as $w)
            <li>
                <strong>{{ $w['item_name'] }}</strong> —
                butuh {{ number_format($w['needed'], 2) }} {{ $w['unit'] ?? '' }},
                tersedia <span class="text-danger">{{ number_format($w['available'], 2) }} {{ $w['unit'] ?? '' }}</span>
            </li>
        @endforeach
    </ul>
    <hr>
    <p class="mb-0">
        <small>
            💡 <strong>Tips:</strong> Kurangi qty di keranjang atau hapus item yang stoknya kurang.
            Pesanan tidak akan bisa di-submit selama ada stok kurang.
        </small>
    </p>
</div>
@endif

@if($errors->has('stock'))
<div class="alert alert-danger">
    <strong>❌ Stok Bermasalah:</strong>
    <pre class="mb-0" style="white-space: pre-wrap; font-family: inherit;">{{ $errors->first('stock') }}</pre>
</div>
@endif
