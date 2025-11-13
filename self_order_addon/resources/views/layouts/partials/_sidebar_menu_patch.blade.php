{{--
================================================================================
  SIDEBAR MENU PATCH — SELF-ORDER QR
================================================================================
  Ini bukan file yang dipakai langsung. Ini template untuk DISALIN ke
  file sidebar admin Anda, biasanya di:
     resources/views/layouts/app.blade.php
     atau
     resources/views/layouts/partials/sidebar.blade.php

  Cari bagian menu sidebar yang memanggil route seperti 'products.index'
  atau 'customers.index', lalu tempelkan menu di bawah ini tepat setelahnya.
================================================================================
--}}

{{-- Menu Meja (Cafe/Resto) --}}
<li class="nav-item">
  <a href="{{ route('tables.index') }}"
     class="nav-link {{ request()->routeIs('tables.*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-chair"></i>
    <p>Meja / Tables</p>
  </a>
</li>

{{-- Menu Kitchen Display System --}}
<li class="nav-item">
  <a href="{{ route('kitchen.index') }}"
     class="nav-link {{ request()->routeIs('kitchen.*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-utensils"></i>
    <p>
      Kitchen Display
      @php
        $pendingCount = \App\Models\Order::whereIn('kitchen_status', ['pending', 'preparing'])->count();
      @endphp
      @if($pendingCount > 0)
        <span class="badge badge-warning right">{{ $pendingCount }}</span>
      @endif
    </p>
  </a>
</li>
