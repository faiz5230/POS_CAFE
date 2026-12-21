@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
    <h2 class="auth-title">Masuk</h2>
    <p class="auth-sub">Gunakan akun staf yang dibuat oleh admin.</p>

    <form action="{{ route('login') }}" method="post" class="mt-4">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autocomplete="email" autofocus>
            @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
        </div>
        <div class="form-group">
            <label for="password">Kata sandi</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
        </div>
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="custom-control-label font-weight-normal" for="remember">Ingat saya</label>
            </div>
            @if (Route::has('password.request') && !config('app.demo'))
                <a href="{{ route('password.request') }}" class="small">Lupa kata sandi?</a>
            @endif
        </div>
        <button type="submit" class="btn btn-dark btn-lg btn-block">Masuk</button>
    </form>

    @if(config('app.demo'))
        <div class="demo-login">
            <p class="demo-login-title">Coba langsung sebagai</p>
            @foreach(\App\Support\Demo::ACCOUNTS as $a)
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ $a['email'] }}">
                    <input type="hidden" name="password" value="{{ \App\Support\Demo::PASSWORD }}">
                    <button class="demo-login-btn">
                        <span class="demo-login-icon"><i class="fas {{ $a['icon'] }}"></i></span>
                        <span><b>{{ $a['label'] }}</b><small>{{ $a['note'] }}</small></span>
                        <i class="fas fa-arrow-right ml-auto"></i>
                    </button>
                </form>
            @endforeach
            @if($table = \App\Models\Table::where('is_active', true)->orderBy('id')->first())
                <a href="{{ url('/order/'.$table->qr_token) }}" class="demo-login-btn demo-login-guest">
                    <span class="demo-login-icon"><i class="fas fa-qrcode"></i></span>
                    <span><b>Pelanggan di meja</b><small>Pesan dari HP seperti setelah scan QR {{ $table->name }}</small></span>
                    <i class="fas fa-arrow-right ml-auto"></i>
                </a>
            @endif
            <p class="demo-login-note">Data demo kembali seperti semula setiap malam pukul 02.00 WIB.</p>
        </div>
    @endif
@endsection
