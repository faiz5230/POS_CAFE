<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
        @if(auth()->user()?->hasPermission('dashboard.view'))
        <li class="nav-item d-none d-sm-inline-block">
            <a href="{{ route('home') }}" class="nav-link">{{ __('dashboard.title') }}</a>
        </li>
        @endif
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        <!-- Language Switcher -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="fas fa-globe"></i> {{ strtoupper(app()->getLocale()) }}
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="{{ route('lang.switch', ['lang' => 'en']) }}" class="dropdown-item">English</a>
                <a href="{{ route('lang.switch', ['lang' => 'es']) }}" class="dropdown-item">Español</a>
            </div>
        </li>

        <!-- User Info -->
        <li class="nav-item d-flex align-items-center mr-2">
            <span class="text-muted" style="font-size: 13px;">
                <i class="fas fa-user-circle"></i> {{ auth()->user()->getFullname() }}
                @if(auth()->user()->role)
                    <small class="d-block" style="opacity:0.7;">{{ auth()->user()->role->display_name }}</small>
                @endif
            </span>
        </li>

        <!-- Settings (kalau ada permission) -->
        @if(auth()->user()?->hasPermission('settings.manage'))
        <li class="nav-item">
            <a href="{{ route('admin.settings.index') }}" class="nav-link" title="Settings">
                <i class="fas fa-cogs"></i>
            </a>
        </li>
        @endif

        <!-- Logout (single, tidak duplikat) -->
        <li class="nav-item">
            <a href="#" class="nav-link"
               style="color: #d32f2f; font-weight: 600;"
               onclick="event.preventDefault(); if(confirm('Logout sekarang?')) document.getElementById('navbar-logout-form').submit();">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
            <form id="navbar-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>
        </li>
    </ul>
</nav>
<!-- /.navbar -->
