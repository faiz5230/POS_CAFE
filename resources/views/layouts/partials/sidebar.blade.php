@php
    $u = auth()->user();
    $can = fn ($p) => $u?->hasPermission($p);
    $activeTableCount = $can('orders.process_payment')
        ? \App\Models\Order::where('order_type', 'self_order')->whereNull('paid_at')->whereDate('created_at', today())->distinct('table_id')->count('table_id')
        : 0;
    $groups = [
        null => [
            ['home', 'Dashboard', 'fa-chart-pie', 'dashboard.view', 'home'],
        ],
        'Penjualan' => [
            ['cart.index', 'Kasir', 'fa-cash-register', 'pos.access', 'cart.*'],
            ['admin.tables.active.index', 'Meja aktif', 'fa-bell-concierge', 'orders.process_payment', 'admin.tables.active.*', $activeTableCount],
            ['orders.index', 'Riwayat pesanan', 'fa-receipt', 'orders.view', 'orders.*'],
            ['kitchen.index', 'Layar dapur', 'fa-fire-burner', 'kitchen.view', 'kitchen.*'],
            ['admin.closing.index', 'Tutup kasir', 'fa-vault', 'closing.create', 'admin.closing.*'],
            ['customers.index', 'Pelanggan', 'fa-user-group', 'customers.view', 'customers.*'],
        ],
        'Menu & meja' => [
            ['products.index', 'Produk', 'fa-mug-hot', 'products.view', 'products.index'],
            ['products.grouped', 'Produk per kategori', 'fa-layer-group', 'products.view', 'products.grouped'],
            ['categories.index', 'Kategori', 'fa-tags', 'categories.view', 'categories.*'],
            ['admin.recipes.index', 'Resep', 'fa-scale-balanced', 'recipes.manage', 'admin.recipes.*'],
            ['tables.index', 'Meja & QR', 'fa-qrcode', 'tables.view', 'tables.*'],
        ],
        'Stok & pembelian' => [
            ['admin.stock.dashboard', 'Ringkasan stok', 'fa-boxes-stacked', 'inventory.view', 'admin.stock.dashboard'],
            ['admin.stock.index', 'Stok bahan', 'fa-warehouse', 'inventory.view', 'admin.stock.index'],
            ['admin.supplier-items.index', 'Master bahan', 'fa-list-check', 'inventory.manage', 'admin.supplier-items.*'],
            ['admin.supplier-categories.index', 'Kategori bahan', 'fa-folder-tree', 'inventory.manage', 'admin.supplier-categories.*'],
            ['admin.purchases.index', 'Pembelian', 'fa-truck-ramp-box', 'purchases.manage', 'admin.purchases.*'],
            ['suppliers.index', 'Supplier', 'fa-handshake', 'suppliers.manage', 'suppliers.*'],
        ],
        'Pengaturan' => [
            ['users.index', 'Pengguna & staf', 'fa-id-badge', 'users.view', 'users.*'],
            ['admin.settings.index', 'Pengaturan', 'fa-sliders', 'settings.manage', 'admin.settings.*'],
        ],
    ];
@endphp
<aside class="main-sidebar sidebar-dark-primary">
    <a href="{{ $can('dashboard.view') ? route('home') : url('/admin') }}" class="brand-link">
        <span class="brand-mark"><i class="fas fa-mug-hot"></i></span>
        <span class="brand-text">{{ config('app.name') }}</span>
    </a>
    <div class="sidebar">
        @if($u)
            <div class="user-panel-ip">
                <span class="avatar">{{ mb_strtoupper(mb_substr($u->first_name, 0, 1)) }}</span>
                <span><span class="name">{{ $u->getFullname() }}</span><small>{{ $u->role?->display_name ?? 'Staf' }}</small></span>
            </div>
        @endif
        <nav>
            <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
                @foreach($groups as $title => $items)
                    @php $visible = array_filter($items, fn ($i) => $can($i[3]) && \Illuminate\Support\Facades\Route::has($i[0])); @endphp
                    @continue(empty($visible))
                    @if($title)<li class="nav-header">{{ $title }}</li>@endif
                    @foreach($visible as $i)
                        <li class="nav-item">
                            <a href="{{ route($i[0]) }}" class="nav-link {{ request()->routeIs($i[4]) ? 'active' : '' }}">
                                <i class="nav-icon fas {{ $i[2] }}"></i>
                                <p>{{ $i[1] }} @if(!empty($i[5]))<span class="badge badge-warning">{{ $i[5] }}</span>@endif</p>
                            </a>
                        </li>
                    @endforeach
                @endforeach
                <li class="nav-header"></li>
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="nav-icon fas fa-arrow-right-from-bracket"></i><p>Keluar</p>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" id="logout-form" class="d-none">@csrf</form>
                </li>
            </ul>
        </nav>
    </div>
</aside>
