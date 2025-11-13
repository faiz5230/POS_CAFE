{{-- ============================================================
PASTE BLOK INI di self_order/menu.blade.php
Lokasi: di setiap kartu produk, biasanya di bawah harga & sebelum tombol "Tambah".

Cara cari lokasi: cari "$product" atau "$p" di dalam loop produk.
Sesuaikan variable ($p atau $product) dengan loop Anda.
============================================================ --}}

{{-- VARIAN 1: Kalau loop pakai variable $product --}}
@if($showStockStatus ?? false)
    @php $status = $stockStatusMap[$product->id] ?? null; @endphp
    @if($status && $status['level'] === 'out')
        <div class="my-2">
            <span class="badge badge-danger" style="font-size:12px;">{{ $status['label'] }}</span>
        </div>
        <button class="btn btn-secondary btn-block" disabled>Tidak Tersedia</button>
    @elseif($status && $status['level'] === 'low')
        <div class="my-2">
            <span class="badge badge-warning" style="font-size:12px;">
                {{ $status['label'] }} (sisa {{ $status['max'] }})
            </span>
        </div>
        {{-- Tombol Tambah dengan logic biasa di bawah --}}
    @endif
@endif


{{-- VARIAN 2: Kalau loop pakai variable $p --}}
@if($showStockStatus ?? false)
    @php $status = $stockStatusMap[$p->id] ?? null; @endphp
    @if($status && $status['level'] === 'out')
        <div class="my-2">
            <span class="badge badge-danger" style="font-size:12px;">{{ $status['label'] }}</span>
        </div>
        <button class="btn btn-secondary btn-block" disabled>Tidak Tersedia</button>
    @elseif($status && $status['level'] === 'low')
        <div class="my-2">
            <span class="badge badge-warning" style="font-size:12px;">
                {{ $status['label'] }} (sisa {{ $status['max'] }})
            </span>
        </div>
    @endif
@endif


{{-- ============================================================
ALTERNATIF SEDERHANA: kalau Anda mau kondisi-kan tombol "Tambah"
disable kalau out-of-stock, ganti tombol existing dengan ini:
============================================================ --}}

@php
    $stockStatus = ($showStockStatus ?? false) ? ($stockStatusMap[$product->id] ?? null) : null;
    $isOutOfStock = $stockStatus && $stockStatus['level'] === 'out';
@endphp

@if($isOutOfStock)
    <button class="btn btn-secondary btn-sm" disabled>
        ❌ Stok Habis
    </button>
@else
    {{-- tombol Tambah/Beli existing --}}
    <a href="{{ route('self_order.product_detail', [$qr_token, $product->id]) }}"
       class="btn btn-primary btn-sm">
        + Tambah
    </a>
@endif
