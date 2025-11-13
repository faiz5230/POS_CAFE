{{--
================================================================================
  SIDEBAR PATCH — ROLE-AWARE MENU
================================================================================
  File ini referensi untuk WRAP menu items di sidebar dengan @can / @auth
  supaya menu hanya muncul sesuai role user.

  Edit file sidebar Anda (biasanya resources/views/layouts/app.blade.php
  atau resources/views/layouts/partials/sidebar.blade.php).
================================================================================
--}}

{{-- Contoh: WRAP tiap menu dengan @if sesuai permission --}}

{{-- DASHBOARD — semua role bisa lihat --}}
<li class="nav-item">
  <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
    <i class="nav-icon fas fa-tachometer-alt"></i>
    <p>Dashboard</p>
  </a>
</li>

{{-- POS — kasir + admin --}}
@if(auth()->user()->hasPermission('pos.access'))
  <li class="nav-item">
    <a href="{{ route('cart.index') }}" class="nav-link {{ request()->routeIs('cart.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-cash-register"></i>
      <p>POS / Kasir</p>
    </a>
  </li>
@endif

{{-- PRODUCTS — admin only --}}
@if(auth()->user()->hasPermission('products.view'))
  <li class="nav-header">PRODUK</li>
  <li class="nav-item">
    <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.index') ? 'active' : '' }}">
      <i class="nav-icon fas fa-box"></i>
      <p>Daftar Produk</p>
    </a>
  </li>
  <li class="nav-item">
    <a href="{{ route('products.grouped') }}" class="nav-link {{ request()->routeIs('products.grouped') ? 'active' : '' }}">
      <i class="nav-icon fas fa-layer-group"></i>
      <p>Produk per Kategori</p>
    </a>
  </li>
@endif

@if(auth()->user()->hasPermission('categories.view'))
  <li class="nav-item">
    <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-tags"></i>
      <p>Kategori</p>
    </a>
  </li>
@endif

{{-- ORDERS --}}
@if(auth()->user()->hasPermission('orders.view'))
  <li class="nav-header">TRANSAKSI</li>
  <li class="nav-item">
    <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-receipt"></i>
      <p>Orders</p>
    </a>
  </li>
@endif

{{-- TABLES --}}
@if(auth()->user()->hasPermission('tables.view'))
  <li class="nav-item">
    <a href="{{ route('tables.index') }}" class="nav-link {{ request()->routeIs('tables.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-chair"></i>
      <p>Meja / Tables</p>
    </a>
  </li>
@endif

{{-- KITCHEN DISPLAY --}}
@if(auth()->user()->hasPermission('kitchen.view'))
  <li class="nav-item">
    <a href="{{ route('kitchen.index') }}" class="nav-link {{ request()->routeIs('kitchen.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-utensils"></i>
      <p>
        Kitchen Display
        @if(auth()->user()->role && !auth()->user()->isAdmin())
          <small class="d-block" style="opacity: 0.7;">
            ({{ auth()->user()->role->categories->pluck('name')->implode(', ') }})
          </small>
        @endif
      </p>
    </a>
  </li>
@endif

{{-- USERS & ROLES — admin only --}}
@if(auth()->user()->hasPermission('users.view'))
  <li class="nav-header">ADMIN</li>
  <li class="nav-item">
    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
      <i class="nav-icon fas fa-users"></i>
      <p>Users & Roles</p>
    </a>
  </li>
@endif

{{-- CUSTOMERS, SUPPLIERS, REPORTS — bisa ditambahkan dengan pola yang sama --}}
@if(auth()->user()->hasPermission('customers.view'))
  <li class="nav-item">
    <a href="{{ route('customers.index') }}" class="nav-link">
      <i class="nav-icon fas fa-user-friends"></i>
      <p>Customers</p>
    </a>
  </li>
@endif

{{-- SETTINGS --}}
@if(auth()->user()->hasPermission('settings.manage'))
  <li class="nav-item">
    <a href="{{ route('settings.index') }}" class="nav-link">
      <i class="nav-icon fas fa-cog"></i>
      <p>Settings</p>
    </a>
  </li>
@endif
