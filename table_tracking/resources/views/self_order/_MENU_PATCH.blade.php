{{--
================================================================================
  MENU VIEW PATCH — TAMBAH TOMBOL "LIHAT STATUS PESANAN"
================================================================================
  Tambahkan ini ke resources/views/self_order/menu.blade.php

  Letak rekomendasi: di ATAS daftar kategori, sebagai banner yang menarik.
  Banner akan TAMPIL hanya jika ada pesanan aktif di meja ini hari ini.
================================================================================
--}}

{{-- Tambahkan ini di awal halaman, setelah header meja --}}

@php
  // Cek apakah ada pesanan aktif di meja ini
  $hasActiveOrders = false;
  if (isset($table)) {
      $hasActiveOrders = \App\Models\Order::where('table_id', $table->id)
          ->where('order_type', 'self_order')
          ->whereDate('created_at', today())
          ->exists();
  }
@endphp

@if($hasActiveOrders)
<div class="track-banner" onclick="window.location='{{ route('self_order.tracking', $qr_token) }}'">
    <div class="track-banner-icon">📋</div>
    <div class="track-banner-text">
        <div class="track-banner-title">Lihat Status Pesanan</div>
        <div class="track-banner-sub">Cek progress pesanan Anda di meja ini</div>
    </div>
    <div class="track-banner-arrow">→</div>
</div>

<style>
  .track-banner {
    background: linear-gradient(135deg, #1976D2, #42a5f5);
    color: #fff;
    padding: 14px 16px;
    border-radius: 12px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(25, 118, 210, 0.25);
    transition: transform 0.15s, box-shadow 0.15s;
  }
  .track-banner:active {
    transform: scale(0.98);
  }
  .track-banner-icon {
    font-size: 28px;
    background: rgba(255,255,255,0.2);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .track-banner-text {
    flex-grow: 1;
  }
  .track-banner-title {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 2px;
  }
  .track-banner-sub {
    font-size: 12px;
    opacity: 0.85;
  }
  .track-banner-arrow {
    font-size: 20px;
    opacity: 0.7;
  }
</style>
@endif

{{-- 
================================================================================
  ALTERNATIF: Tombol fixed di bawah halaman menu (selalu tampil)
================================================================================
  Kalau Anda mau tombol "Lihat Status" tetap visible saat scroll,
  pakai versi fixed bottom button.
--}}

@if($hasActiveOrders)
<a href="{{ route('self_order.tracking', $qr_token) }}" class="floating-track-btn">
    <i>📋</i> Lihat Status Pesanan
</a>

<style>
  .floating-track-btn {
    position: fixed;
    bottom: 70px; /* di atas tombol cart */
    right: 16px;
    background: #ff9800;
    color: #fff;
    padding: 10px 16px;
    border-radius: 24px;
    text-decoration: none;
    font-weight: 600;
    box-shadow: 0 3px 12px rgba(255, 152, 0, 0.4);
    z-index: 99;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .floating-track-btn:active {
    transform: scale(0.95);
  }
</style>
@endif
