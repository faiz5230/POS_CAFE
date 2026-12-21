@extends('layouts.admin')
@section('title', 'Layar dapur')
@section('content-header', 'Layar dapur')
@section('content-actions')
    <span class="live-pill"><span class="live-dot"></span> Langsung · diperbarui tiap 10 detik</span>
@endsection

@section('content')
    @if($handledCategories)
        <p class="text-muted mb-3">Menangani kategori: <b>{{ $handledCategories }}</b></p>
    @endif
    <div class="kds">
        @foreach([
            ['pending', 'Menunggu', $pending, 'Belum ada pesanan baru.', 'fa-hourglass-half'],
            ['preparing', 'Sedang dibuat', $preparing, 'Belum ada yang dikerjakan.', 'fa-fire-burner'],
            ['ready', 'Siap diantar', $ready, 'Belum ada yang siap.', 'fa-bell-concierge'],
        ] as [$mode, $title, $list, $empty, $icon])
            <section class="kds-lane kds-{{ $mode }}">
                <header><i class="fas {{ $icon }}"></i> {{ $title }} <span>{{ $list->count() }}</span></header>
                <div class="kds-list">
                    @forelse($list as $item)
                        @include('admin.kitchen.partials.item-card', ['item' => $item, 'mode' => $mode])
                    @empty
                        <p class="kds-empty">{{ $empty }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
    <script>setTimeout(() => location.reload(), 10000);</script>
@endsection
