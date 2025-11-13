{{--
================================================================================
  SIDEBAR PATCH — TAMBAH MENU "MEJA AKTIF" UNTUK KASIR
================================================================================
  TAMBAHKAN ke resources/views/layouts/partials/sidebar.blade.php

  Posisi: di section "Sales" (setelah Order List, sebelum Customers)
================================================================================
--}}

@if(auth()->user()?->hasPermission('orders.process_payment'))
<li class="nav-item">
    <a href="{{ route('admin.tables.active.index') }}"
       class="nav-link {{ request()->routeIs('admin.tables.active.*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-chair"></i>
        <p>
            Meja Aktif
            @php
                $activeCount = \App\Models\Order::where('order_type', 'self_order')
                    ->whereNull('paid_at')
                    ->whereDate('created_at', today())
                    ->distinct('table_id')
                    ->count('table_id');
            @endphp
            @if($activeCount > 0)
                <span class="badge badge-warning right">{{ $activeCount }}</span>
            @endif
        </p>
    </a>
</li>
@endif
