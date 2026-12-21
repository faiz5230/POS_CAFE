@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
  <h1 class="mb-3">📜 Recipe / Bahan Per Produk</h1>
  <p class="text-muted">Setiap kali produk dengan recipe dipesan, stok bahan otomatis berkurang sesuai resep.</p>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  <div class="row mb-3">
    <div class="col-md-4">
      <div class="card bg-primary text-white">
        <div class="card-body"><h6>Total Produk</h6><h2 class="m-0">{{ $totalProducts }}</h2></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-success text-white">
        <div class="card-body"><h6>Sudah Punya Recipe</h6><h2 class="m-0">{{ $withRecipe }}</h2></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-warning text-dark">
        <div class="card-body"><h6>Belum Punya Recipe</h6><h2 class="m-0">{{ $withoutRecipe }}</h2></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <form method="GET" class="form-inline">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2" placeholder="🔍 Cari produk...">
        <label class="mr-2">
          <input type="checkbox" name="no_recipe" value="1" {{ request('no_recipe') ? 'checked' : '' }} onchange="this.form.submit()">
          Belum ada recipe
        </label>
        <button class="btn btn-primary">Filter</button>
      </form>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover m-0">
        <thead class="thead-light">
          <tr>
            <th>Produk</th>
            <th>Kategori</th>
            <th>Bahan-Bahan (Recipe)</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($products as $p)
            <tr>
              <td><strong>{{ $p->name }}</strong></td>
              <td>{{ $p->category->name ?? '-' }}</td>
              <td>
                @if($p->recipeItems->isEmpty())
                  <small class="text-muted">— Belum ada recipe —</small>
                @else
                  <small>
                    @foreach($p->recipeItems as $r)
                      {{ $r->supplierItem->name ?? '?' }} ({{ rtrim(rtrim(number_format($r->quantity, 4, '.', ','), '0'), '.') }} {{ $r->unit_input ?? ($r->supplierItem->unit ?? '') }})@if(!$loop->last), @endif
                    @endforeach
                  </small>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('admin.recipes.edit', $p) }}" class="btn btn-sm btn-{{ $p->recipeItems->isEmpty() ? 'warning' : 'primary' }}">
                  {{ $p->recipeItems->isEmpty() ? 'Setup Recipe' : 'Edit' }}
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted text-center py-4">Tidak ada produk.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $products->appends(request()->query())->links() }}</div>
</div>
@endsection
