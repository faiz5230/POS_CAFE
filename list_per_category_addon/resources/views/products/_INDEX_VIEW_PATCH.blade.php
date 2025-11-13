{{--
================================================================================
  PATCH VIEW — FITUR C: Filter Kategori di products/index.blade.php
================================================================================
  File ini referensi snippet untuk DISISIPKAN ke:
     resources/views/products/index.blade.php

  Ikuti dua langkah di bawah.
================================================================================
--}}

{{-- ================================================================
     LANGKAH 1 — TAMBAH FILTER BAR DI ATAS TABEL
     Taruh setelah judul halaman, SEBELUM <table>
================================================================ --}}

<div class="card mb-3">
  <div class="card-body">
    <form method="GET" class="form-inline">
      {{-- Search --}}
      <div class="input-group mr-2 mb-2" style="width: 280px;">
        <input type="text" name="search" value="{{ request('search') }}"
               class="form-control" placeholder="🔍 Cari nama / barcode...">
      </div>

      {{-- Filter Kategori --}}
      <select name="category" class="form-control mr-2 mb-2" onchange="this.form.submit()">
        <option value="">🏷️ Semua Kategori</option>
        @foreach($categories as $cat)
          <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
            {{ $cat->icon }} {{ $cat->name }}
          </option>
        @endforeach
        <option value="uncategorized" {{ request('category') === 'uncategorized' ? 'selected' : '' }}>
          ⚠️ Tanpa Kategori
        </option>
      </select>

      {{-- Filter Status --}}
      <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
        <option value="">— Semua Status —</option>
        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
      </select>

      <button class="btn btn-primary mb-2"><i class="fas fa-search"></i> Filter</button>

      @if(request()->hasAny(['search', 'category', 'status']))
        <a href="{{ route('products.index') }}" class="btn btn-link mb-2">
          <i class="fas fa-times"></i> Reset
        </a>
      @endif
    </form>
  </div>
</div>


{{-- ================================================================
     LANGKAH 2 — TAMBAH KOLOM KATEGORI DI TABEL
     Cari <thead> di products/index.blade.php, tambahkan kolom Kategori
================================================================ --}}

{{-- Di <thead>, tambahkan <th> ini SETELAH kolom "Nama": --}}
<th>Kategori</th>

{{-- Di <tbody> loop produk, tambahkan <td> ini sesuai urutan kolom di atas: --}}
<td>
  @if($product->category)
    <a href="{{ route('products.index') }}?category={{ $product->category->slug }}">
      <span class="badge" style="background: {{ $product->category->color ?? '#6c757d' }}; color: white; font-size:12px; padding:5px 8px;">
        {{ $product->category->icon }} {{ $product->category->name }}
      </span>
    </a>
  @else
    <span class="badge badge-secondary" style="font-size:12px; padding:5px 8px;">⚠️ Tanpa Kategori</span>
  @endif
</td>


{{-- ================================================================
     LANGKAH 3 — UPDATE PAGINATION LINK
     Supaya pagination mempertahankan filter
================================================================ --}}

{{-- Ganti: --}}
{{-- {{ $products->links() }} --}}

{{-- Jadi: --}}
{{ $products->appends(request()->query())->links() }}


{{-- ================================================================
     LANGKAH 4 — OPSIONAL: TAMBAH DROPDOWN KATEGORI DI FORM CREATE/EDIT
================================================================ --}}

{{-- Di resources/views/products/create.blade.php dan edit.blade.php,
     tambahkan field ini setelah field "Nama Produk": --}}

<div class="form-group">
  <label>Kategori</label>
  <select name="category_id" class="form-control">
    <option value="">— Tanpa Kategori —</option>
    @foreach($categories as $cat)
      <option value="{{ $cat->id }}"
        {{ old('category_id', $product->category_id ?? request('category_id')) == $cat->id ? 'selected' : '' }}>
        {{ $cat->icon }} {{ $cat->name }}
      </option>
    @endforeach
  </select>
  <small class="form-text text-muted">Pilih kategori agar produk muncul di menu customer yang tepat.</small>
</div>
