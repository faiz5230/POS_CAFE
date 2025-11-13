@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">
        <i class="fas fa-utensils"></i> Kitchen Display
      </h1>
      @if($handledCategories)
        <small class="text-muted">
          Kategori yang Anda tangani: <strong>{{ $handledCategories }}</strong>
        </small>
      @endif
    </div>
    <div>
      <span class="badge badge-success" id="liveBadge" style="font-size: 14px; padding: 8px 12px;">
        🔴 Live · Refresh tiap 10 detik
      </span>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
  @endif

  {{-- 3 Kolom Status --}}
  <div class="row">
    {{-- KOLOM 1: PENDING --}}
    <div class="col-md-4">
      <div class="card border-warning">
        <div class="card-header bg-warning text-dark">
          <h4 class="m-0">
            ⏳ Menunggu ({{ $pending->count() }})
          </h4>
        </div>
        <div class="card-body p-2" style="max-height: 75vh; overflow-y: auto;">
          @forelse($pending as $item)
            @include('admin.kitchen.partials.item-card', ['item' => $item, 'mode' => 'pending'])
          @empty
            <p class="text-muted text-center py-4">Tidak ada pesanan menunggu.</p>
          @endforelse
        </div>
      </div>
    </div>

    {{-- KOLOM 2: PREPARING --}}
    <div class="col-md-4">
      <div class="card border-info">
        <div class="card-header bg-info text-white">
          <h4 class="m-0">
            👨‍🍳 Sedang Dimasak ({{ $preparing->count() }})
          </h4>
        </div>
        <div class="card-body p-2" style="max-height: 75vh; overflow-y: auto;">
          @forelse($preparing as $item)
            @include('admin.kitchen.partials.item-card', ['item' => $item, 'mode' => 'preparing'])
          @empty
            <p class="text-muted text-center py-4">Tidak ada yang sedang dimasak.</p>
          @endforelse
        </div>
      </div>
    </div>

    {{-- KOLOM 3: READY --}}
    <div class="col-md-4">
      <div class="card border-success">
        <div class="card-header bg-success text-white">
          <h4 class="m-0">
            ✅ Siap Antar ({{ $ready->count() }})
          </h4>
        </div>
        <div class="card-body p-2" style="max-height: 75vh; overflow-y: auto;">
          @forelse($ready as $item)
            @include('admin.kitchen.partials.item-card', ['item' => $item, 'mode' => 'ready'])
          @empty
            <p class="text-muted text-center py-4">Tidak ada yang siap.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  // Auto refresh halaman tiap 10 detik
  setTimeout(() => location.reload(), 10000);
</script>
@endsection
