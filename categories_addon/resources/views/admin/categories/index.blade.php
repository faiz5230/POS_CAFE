@extends('layouts.app')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0"><i class="fas fa-tags"></i> Manajemen Kategori</h1>
    <a href="{{ route('categories.create') }}" class="btn btn-primary">
      <i class="fas fa-plus"></i> Tambah Kategori
    </a>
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
            <th class="text-center" style="width:160px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($categories as $cat)
            <tr>
              <td class="text-center"><strong>{{ $cat->sort_order }}</strong></td>
              <td class="text-center" style="font-size:24px;">{{ $cat->icon ?: '📁' }}</td>
              <td><strong>{{ $cat->name }}</strong>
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
                <span class="badge badge-info">{{ $cat->products_count }} produk</span>
              </td>
              <td class="text-center">
                @if($cat->is_active)
                  <i class="fas fa-check text-success"></i>
                @else
                  <i class="fas fa-times text-danger"></i>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('categories.edit', $cat) }}" class="btn btn-sm btn-warning" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <form action="{{ route('categories.destroy', $cat) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Hapus kategori {{ $cat->name }}? Tidak bisa di-undo.')">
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
    Kolom <em>Sort Order</em> menentukan urutan tampil kategori di menu customer.
    Angka kecil tampil duluan (1, 2, 3, ...).
  </div>
</div>
@endsection
