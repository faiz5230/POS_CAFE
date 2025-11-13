<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{route('home')}}" class="brand-link">
        <img src="{{ asset('images/logo.png') }}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3"
             style="opacity: .8">
        <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="{{route('home')}}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>{{ __('dashboard.title') }}</p>
                    </a>
                </li>

                <!-- Products -->
                <li class="nav-header">PRODUK</li>
            @if(auth()->user()?->hasPermission('products.view'))
            <li class="nav-item">
              <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.index') ? 'active' : '' }}">
                <i class="nav-icon fas fa-box"></i>
                <p>Daftar Produk</p>
              </a>
            </li>
        @endif
            @if(auth()->user()?->hasPermission('products.view'))
            <li class="nav-item">
              <a href="{{ route('products.grouped') }}" class="nav-link {{ request()->routeIs('products.grouped') ? 'active' : '' }}">
                <i class="nav-icon fas fa-layer-group"></i>
                <p>Produk per Kategori</p>
              </a>
            </li>
        @endif
            @if(auth()->user()?->hasPermission('categories.view'))
            <li class="nav-item">
              <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-tags"></i>
                <p>Kelola Kategori</p>
              </a>
            </li>
        @endif
                @if(auth()->user()?->hasPermission('categories.view'))
            <li class="nav-item">
                    <a href="{{ route('categories.index') }}"
                        class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tags"></i>
                        <p>Kategori</p>
                    </a>
                </li>
        @endif
				{{-- Menu Meja (Cafe/Resto) --}}
				@if(auth()->user()?->hasPermission('tables.view'))
            <li class="nav-item">
					<a href="{{ route('tables.index') }}"
					class="nav-link {{ request()->routeIs('tables.*') ? 'active' : '' }}">
						<i class="nav-icon fas fa-chair"></i>
						<p>Meja / Tables</p>
					</a>
				</li>
        @endif

				{{-- Menu Kitchen Display --}}
				@if(auth()->user()?->hasPermission('kitchen.view'))
            <li class="nav-item">
					<a href="{{ route('kitchen.index') }}"
						class="nav-link {{ request()->routeIs('kitchen.*') ? 'active' : '' }}">
						<i class="nav-icon fas fa-utensils"></i>
				<p>Kitchen Display</p>
					</a>
				</li>
        @endif

                <li class="nav-header">{{ __('Sales') }}</li>
                <!-- POS Cart -->
                @if(auth()->user()?->hasPermission('pos.access'))
            <li class="nav-item">
                    <a href="{{ route('cart.index') }}" class="nav-link {{ activeSegment('cart') }}">
                        <i class="nav-icon fas fa-cart-plus"></i>
                        <p>{{ __('POS') }}</p>
                    </a>
                </li>
        @endif

                <!-- Orders -->
                @if(auth()->user()?->hasPermission('orders.view'))
            <li class="nav-item">
                    <a href="{{ route('orders.index') }}" class="nav-link {{ activeSegment('orders') }}">
                        <i class="nav-icon fas fa-shopping-cart"></i>
                        <p>{{ __('Order List') }}</p>
                    </a>
                </li>

        @if(auth()->user()?->hasPermission('orders.process_payment'))
        <li class="nav-item">
            <a href="{{ route('admin.tables.active.index') }}"
               class="nav-link {{ request()->routeIs('admin.tables.active.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-chair"></i>
                <p>
                    Meja Aktif
                    @php
                        $activeTableCount = \App\Models\Order::where('order_type', 'self_order')
                            ->whereNull('paid_at')
                            ->whereDate('created_at', today())
                            ->distinct('table_id')
                            ->count('table_id');
                    @endphp
                    @if($activeTableCount > 0)
                        <span class="badge badge-warning right">{{ $activeTableCount }}</span>
                    @endif
                </p>
            </a>
        </li>
        @endif

        @endif

                <!-- Customers -->
                @if(auth()->user()?->hasPermission('customers.view'))
            <li class="nav-item">
                    <a href="{{ route('customers.index') }}" class="nav-link {{ activeSegment('customers') }}">
                        <i class="nav-icon fas fa-users"></i>
                        <p>{{ __('customer.title') }}</p>
                    </a>
                </li>
        @endif

                @if(auth()->user()?->hasPermission('purchases.manage'))
                <li class="nav-header">{{ __('Purchases') }}</li>
                <!-- Purchases (Dropdown) -->
                <li class="nav-item {{ request()->routeIs('purchases.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ activeSegment('purchases') }}">
                        <i class="nav-icon fas fa-box"></i>
                        <p>
                            {{ __('Purchases') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('purchases.create') }}" class="nav-link {{ request()->routeIs('purchases.create') ? 'active' : '' }}">
                                <i class="far fa-circle nav-icon"></i>
                                <p>{{ __('New Purchase') }}</p>
                            </a>
                        </li>
            <li class="nav-item">
                            <a href="{{ route('purchases.index') }}" class="nav-link {{ request()->routeIs('purchases.index') ? 'active' : '' }}">
                                <i class="far fa-circle nav-icon"></i>
                                <p>{{ __('All Purchases') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif
                <!-- Suppliers -->
                @if(auth()->user()?->hasPermission('suppliers.manage'))
            <li class="nav-item">
                    <a href="{{ route('suppliers.index') }}" class="nav-link {{ activeSegment('suppliers') }}">
                        <i class="nav-icon fas fa-truck"></i>
                        <p>{{ __('Supplier') }}</p>
                    </a>
                </li>

                <li class="nav-header">{{ __('Extra') }}</li>
                <!-- Settings -->
                @if(auth()->user()?->hasPermission('settings.manage'))
            <li class="nav-item">
                    <a href="{{ route('admin.settings.index') }}" class="nav-link {{ activeSegment('settings') }}">
                        <i class="nav-icon fas fa-cogs"></i>
                        <p>{{ __('settings.title') }}</p>
                    </a>
                </li>

                <!-- Logout -->
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p>{{ __('common.Logout') }}</p>
                    </a>
                    <form action="{{route('logout')}}" method="POST" id="logout-form" class="d-none">
                        @csrf
                    </form>
                </li>
                    @if(auth()->user()?->hasPermission('users.view'))
            <li class="nav-header">ADMIN</li>
            <li class="nav-item">
              <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-users"></i>
                <p>Users & Staff</p>
              </a>
            </li>
        @endif
        @endif
        @endif
        


        
        @if(auth()->user()?->hasPermission('closing.create'))
        <li class="nav-item">
            <a href="{{ route('admin.closing.index') }}"
               class="nav-link {{ request()->routeIs('admin.closing.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-cash-register"></i>
                <p>
                    Closing Harian
                    @if(auth()->user()->isAdmin())
                        @php
                            $pendingClosings = \App\Models\DailyClosing::where('status', 'pending')->count();
                        @endphp
                        @if($pendingClosings > 0)
                            <span class="badge badge-warning right">{{ $pendingClosings }}</span>
                        @endif
                    @endif
                </p>
            </a>
        </li>
        @endif
        
        @if(auth()->user()?->hasPermission('inventory.view'))
            <li class="nav-header">INVENTORY</li>
            <li class="nav-item">
                <a href="{{ route('admin.stock.dashboard') }}" class="nav-link">
                    <i class="nav-icon fas fa-boxes"></i> <p>Dashboard Stok</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.stock.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-warehouse"></i> <p>Stok Bahan</p>
                </a>
            </li>
        @endif
        @if(auth()->user()?->hasPermission('inventory.manage'))
            <li class="nav-item">
                <a href="{{ route('admin.supplier-items.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-list"></i> <p>Master Item</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.supplier-categories.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-tags"></i> <p>Kategori Item</p>
                </a>
            </li>
        @endif
        @if(auth()->user()?->hasPermission('recipes.manage'))
            <li class="nav-item">
                <a href="{{ route('admin.recipes.index') }}" class="nav-link">
                    <i class="nav-icon fas fa-receipt"></i> <p>Recipe Produk</p>
                </a>
            </li>
        @endif
        
        @if(auth()->user()?->isAdmin())
            <li class="nav-item">
                <a href="{{ route('admin.settings.index') }}"
                   class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cog"></i>
                    <p>Pengaturan</p>
                </a>
            </li>
        @endif
        </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
