<nav class="main-header navbar navbar-expand">
    <ul class="navbar-nav align-items-center">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Buka/tutup menu"><i class="fas fa-bars"></i></a>
        </li>
        <li class="nav-item d-none d-md-flex align-items-center ml-2 text-muted" style="font-size:.85rem">
            <i class="far fa-calendar mr-2"></i>{{ now()->locale('id')->translatedFormat('l, j F Y') }}
        </li>
    </ul>
    <ul class="navbar-nav ml-auto align-items-center">
        @if(auth()->user()?->hasPermission('pos.access') && !request()->routeIs('cart.*'))
            <li class="nav-item mr-2 d-none d-sm-block">
                <a href="{{ route('cart.index') }}" class="btn btn-primary btn-sm"><i class="fas fa-cash-register mr-1"></i> Buka kasir</a>
            </li>
        @endif
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" aria-label="Bahasa"><i class="fas fa-globe mr-1"></i>{{ strtoupper(app()->getLocale()) }}</a>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="{{ route('lang.switch', ['lang' => 'id']) }}" class="dropdown-item">Bahasa Indonesia</a>
                <a href="{{ route('lang.switch', ['lang' => 'en']) }}" class="dropdown-item">English</a>
            </div>
        </li>
        @if(auth()->user()?->hasPermission('settings.manage'))
            <li class="nav-item"><a href="{{ route('admin.settings.index') }}" class="nav-link" title="Pengaturan"><i class="fas fa-sliders"></i></a></li>
        @endif
        <li class="nav-item">
            <a href="#" class="nav-link" title="Keluar" onclick="event.preventDefault(); document.getElementById('navbar-logout-form').submit();"><i class="fas fa-arrow-right-from-bracket"></i></a>
            <form id="navbar-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
        </li>
    </ul>
</nav>
