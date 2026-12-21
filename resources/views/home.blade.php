@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content-header', 'Halo, ' . auth()->user()->first_name)

@php
    $rp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
    $maxDay = max(1, $days->max('value'));
    $maxHour = max(1, $hourly->max('value'));
    $maxTop = max(1, (int) ($top->max('qty') ?? 1));
    $methodLabel = ['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit', 'credit' => 'Kartu kredit', 'transfer' => 'Transfer'];
    $methodTotal = max(1, $methods->sum());
    $iconFor = ['coffee' => 'fa-mug-hot', 'drink' => 'fa-glass-water', 'food' => 'fa-bowl-food', 'dessert' => 'fa-cake-candles', 'snack' => 'fa-cookie-bite'];
@endphp

@section('content-actions')
    @if($openOrders)
        <a href="{{ Route::has('admin.tables.active.index') ? route('admin.tables.active.index') : route('orders.index') }}" class="btn btn-light"><i class="fas fa-bell-concierge mr-1"></i> {{ $openOrders }} pesanan belum dibayar</a>
    @endif
@endsection

@section('content')
<div class="dash">
    <div class="kpis">
        <div class="kpi kpi-hero">
            <span class="kpi-label">Pendapatan hari ini</span>
            <span class="kpi-value">{{ $rp($todayRevenue) }}</span>
            <span class="kpi-foot">
                @if(!is_null($revenueChange))
                    <span class="trend {{ $revenueChange >= 0 ? 'up' : 'down' }}"><i class="fas fa-arrow-{{ $revenueChange >= 0 ? 'up' : 'down' }}"></i> {{ abs($revenueChange) }}%</span> dibanding kemarin
                @else
                    Belum ada data kemarin
                @endif
            </span>
        </div>
        <div class="kpi"><span class="kpi-label">Pesanan hari ini</span><span class="kpi-value">{{ number_format($todayOrders, 0, ',', '.') }}</span><span class="kpi-foot">{{ $openOrders }} masih berjalan</span></div>
        <div class="kpi"><span class="kpi-label">Rata-rata per pesanan</span><span class="kpi-value">{{ $rp($avgTicket) }}</span><span class="kpi-foot">30 hari terakhir</span></div>
        <div class="kpi"><span class="kpi-label">Pendapatan 30 hari</span><span class="kpi-value">{{ $rp($monthRevenue) }}</span><span class="kpi-foot">{{ number_format($monthOrders, 0, ',', '.') }} pesanan · {{ $customersCount }} pelanggan terdaftar</span></div>
    </div>

    <div class="dash-grid">
        <section class="card dash-chart">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Pendapatan 14 hari</h3>
                <span class="text-muted small">tertinggi {{ $rp($maxDay) }}</span>
            </div>
            <div class="card-body">
                <div class="bars">
                    @foreach($days as $d)
                        <div class="bar {{ $d['today'] ? 'is-today' : '' }}" title="{{ $d['label'] }}: {{ $rp($d['value']) }}">
                            <span class="bar-fill" style="height: {{ max(2, round($d['value'] / $maxDay * 100)) }}%"></span>
                            <span class="bar-label">{{ $d['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3 class="card-title">Menu terlaris</h3></div>
            <ul class="top-list">
                @forelse($top as $i => $t)
                    <li>
                        <span class="top-icon" style="--tone: {{ $t->color ?? '#a1887f' }}"><i class="fas {{ $iconFor[$t->slug] ?? 'fa-utensils' }}"></i></span>
                        <span class="top-main">
                            <b>{{ $t->name }}</b>
                            <span class="top-track"><span style="width: {{ round($t->qty / $maxTop * 100) }}%"></span></span>
                        </span>
                        <span class="top-num"><b>{{ number_format($t->qty, 0, ',', '.') }}</b><small>{{ $rp($t->revenue) }}</small></span>
                    </li>
                @empty
                    <li class="text-muted">Belum ada penjualan.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="card-header"><h3 class="card-title">Jam ramai</h3></div>
            <div class="card-body">
                <div class="bars bars-sm">
                    @foreach($hourly as $h)
                        <div class="bar" title="Pukul {{ $h['label'] }}.00: {{ $h['value'] }} pesanan">
                            <span class="bar-fill" style="height: {{ max(2, round($h['value'] / $maxHour * 100)) }}%"></span>
                            <span class="bar-label">{{ $h['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h3 class="card-title">Metode bayar</h3></div>
            <div class="card-body">
                <div class="stack">
                    @foreach($methods as $m => $v)
                        <span class="stack-{{ $loop->index }}" style="width: {{ $v / $methodTotal * 100 }}%"></span>
                    @endforeach
                </div>
                <ul class="legend">
                    @foreach($methods as $m => $v)
                        <li><span class="dot stack-{{ $loop->index }}"></span>{{ $methodLabel[$m] ?? ucfirst($m) }}<b>{{ round($v / $methodTotal * 100) }}%</b></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Perlu diisi ulang</h3>
                @if(Route::has('admin.stock.index') && auth()->user()->hasPermission('inventory.view'))<a href="{{ route('admin.stock.index') }}" class="small">Lihat stok</a>@endif
            </div>
            <ul class="restock">
                @foreach($lowIngredients as $s)
                    <li><span><b>{{ $s->name }}</b><small>bahan · min {{ rtrim(rtrim(number_format($s->min_stock, 2, ',', '.'), '0'), ',') }} {{ $s->unit }}</small></span><span class="badge badge-danger">{{ rtrim(rtrim(number_format($s->current_stock, 2, ',', '.'), '0'), ',') }} {{ $s->unit }}</span></li>
                @endforeach
                @foreach($lowProducts as $p)
                    <li><span><b>{{ $p->name }}</b><small>stok menu</small></span><span class="badge badge-warning">{{ $p->quantity }} porsi</span></li>
                @endforeach
                @if($lowIngredients->isEmpty() && $lowProducts->isEmpty())
                    <li class="text-muted"><span>Semua stok aman.</span></li>
                @endif
            </ul>
        </section>
    </div>
</div>
@endsection
