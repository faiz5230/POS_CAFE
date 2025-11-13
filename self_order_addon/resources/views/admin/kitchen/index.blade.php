@extends('layouts.app')

@push('styles')
<style>
  .kds-columns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
  @media (max-width: 992px) { .kds-columns { grid-template-columns: 1fr; } }
  .kds-col { background: #f5f5f5; border-radius: 12px; padding: 12px; min-height: 400px; }
  .kds-col h4 { margin: 0 0 12px 0; padding: 8px 12px; border-radius: 8px; color: #fff; font-size: 18px; }
  .kds-col.pending h4 { background: #ff9800; }
  .kds-col.preparing h4 { background: #2196f3; }
  .kds-col.ready h4 { background: #4caf50; }

  .order-card {
    background: #fff; border-radius: 10px; padding: 12px; margin-bottom: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 5px solid #999;
  }
  .order-card.urgent { border-left-color: #d32f2f; }
  .order-card .meta {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 8px; font-size: 13px;
  }
  .order-card .items { font-size: 14px; }
  .order-card .item { padding: 4px 0; border-bottom: 1px dashed #eee; }
  .order-card .item:last-child { border: 0; }
  .order-card .note {
    font-size: 12px; color: #d84315; background: #fff3e0;
    padding: 3px 8px; border-radius: 4px; margin-top: 3px; display: inline-block;
  }
  .order-card .actions { margin-top: 10px; }
  .order-card .actions button { width: 100%; }
  .wait-time { font-weight: 700; }
  .wait-time.hot { color: #d32f2f; }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0"><i class="fas fa-utensils"></i> Kitchen Display</h1>
    <div>
      <span class="badge badge-success" id="connection-status">Live</span>
      <small class="text-muted">Auto-refresh setiap 10 detik</small>
    </div>
  </div>

  <div class="kds-columns">
    {{-- PENDING --}}
    <div class="kds-col pending">
      <h4>⏳ Menunggu ({{ $pending->count() }})</h4>
      <div id="col-pending">
        @foreach($pending as $o)
          @include('admin.kitchen._card', ['order' => $o, 'action' => 'start'])
        @endforeach
        @if($pending->isEmpty())
          <p class="text-muted text-center py-3">Tidak ada pesanan menunggu.</p>
        @endif
      </div>
    </div>

    {{-- PREPARING --}}
    <div class="kds-col preparing">
      <h4>👨‍🍳 Dimasak ({{ $preparing->count() }})</h4>
      <div id="col-preparing">
        @foreach($preparing as $o)
          @include('admin.kitchen._card', ['order' => $o, 'action' => 'ready'])
        @endforeach
        @if($preparing->isEmpty())
          <p class="text-muted text-center py-3">Tidak ada yang sedang dimasak.</p>
        @endif
      </div>
    </div>

    {{-- READY --}}
    <div class="kds-col ready">
      <h4>✅ Siap Antar ({{ $ready->count() }})</h4>
      <div id="col-ready">
        @foreach($ready as $o)
          @include('admin.kitchen._card', ['order' => $o, 'action' => 'served'])
        @endforeach
        @if($ready->isEmpty())
          <p class="text-muted text-center py-3">Tidak ada yang siap.</p>
        @endif
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  // Auto-refresh setiap 10 detik
  setInterval(() => location.reload(), 10000);

  // Play notification sound kalau ada pesanan baru (optional)
  // new Audio('/sounds/ding.mp3').play();
</script>
@endpush
@endsection
