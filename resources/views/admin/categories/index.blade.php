@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0"><i class="fas fa-tags"></i> Manajemen Kategori</h1>
    <div>
      <a href="{{ route('products.grouped') }}" class="btn btn-info">
        <i class="fas fa-layer-group"></i> View Grouped Products
      </a>
      <a href="{{ route('categories.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Kategori
      </a>
    </div>
  </div>

  {{-- Summary Cards --}}
  <div class="row mb-3">
    <div class="col-md-3">
      <div class="small-box bg-info">
        <div class="inner">
          <h3>{{ $summary['total_categories'] }}</h3>
          <p>Total Kategori</p>
        </div>
        <div class="icon"><i class="fas fa-tags"></i></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="small-box bg-success">
        <div class="inner">
          <h3>{{ $summary['active_categories'] }}</h3>
          <p>Kategori Aktif</p>
        </div>
        <div class="icon"><i class="fas fa-check-circle"></i></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="small-box bg-primary">
        <div class="inner">
          <h3>{{ $summary['total_products'] }}</h3>
          <p>Total Produk</p>
        </div>
        <div class="icon"><i class="fas fa-box"></i></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="small-box {{ $summary['uncategorized_products'] > 0 ? 'bg-warning' : 'bg-secondary' }}">
        <div class="inner">
          <h3>{{ $summary['uncategorized_products'] }}</h3>
          <p>Produk Tanpa Kategori</p>
        </div>
        <div class="icon"><i class="fas fa-question-circle"></i></div>
      </div>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  <div class="card">
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="thead-light">
          <tr>
            <th style="width:60px;" class="text-center">Urut</th>
            <th style="width:70px;" class="text-center">Ikon</th>
            <th>Nama</th>
            <th>Slug</th>
            <th class="text-center">Warna</th>
            <th class="text-center">Jumlah Produk</th>
            <th class="text-center">Aktif</th>
            <th class="text-center" style="width:220px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($categories as $cat)
            <tr>
              <td class="text-center"><strong>{{ $cat->sort_order }}</strong></td>
              <td class="text-center" style="font-size:24px;">{{ $cat->icon ?: '📁' }}</td>
              <td>
                <strong>{{ $cat->name }}</strong>
                @if($cat->description)
                  <br><small class="text-muted">{{ $cat->description }}</small>
                @endif
              </td>
              <td><code>{{ $cat->slug }}</code></td>
              <td class="text-center">
                @if($cat->color)
                  <span style="display:inline-block; width:28px; height:28px; background:{{ $cat->color }}; border-radius:4px; border:1px solid #ddd;"></span>
                  <small class="d-block">{{ $cat->color }}</small>
                @else - @endif
              </td>
              <td class="text-center">
                @if($cat->products_count > 0)
                  <a href="{{ route('categories.products', $cat) }}" class="badge badge-info"
                     style="font-size:13px; padding:6px 10px;" title="Lihat produk di kategori ini">
                    {{ $cat->products_count }} produk
                  </a>
                @else
                  <span class="badge badge-secondary" style="font-size:13px; padding:6px 10px;">
                    0 produk
                  </span>
                @endif
              </td>
              <td class="text-center">
                @if($cat->is_active)
                  <i class="fas fa-check text-success" title="Aktif"></i>
                @else
                  <i class="fas fa-times text-danger" title="Nonaktif"></i>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('categories.products', $cat) }}" class="btn btn-sm btn-info" title="Lihat produk">
                  <i class="fas fa-eye"></i>
                </a>
                <a href="{{ route('categories.edit', $cat) }}" class="btn btn-sm btn-warning" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <form action="{{ route('categories.destroy', $cat) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger" title="Hapus"
                          @if($cat->products_count > 0) disabled @endif>
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center py-5 text-muted">
              Belum ada kategori. Klik <em>Tambah Kategori</em>.
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $categories->links() }}</div>

  <div class="alert alert-info mt-3">
    <i class="fas fa-lightbulb"></i>
    <strong>Tips:</strong>
    Klik badge "X produk" atau icon <i class="fas fa-eye"></i> untuk melihat daftar produk di kategori tersebut.
    Klik <strong>"View Grouped Products"</strong> di atas untuk melihat semua produk dikelompokkan per kategori.
  </div>
</div>
@endsection
