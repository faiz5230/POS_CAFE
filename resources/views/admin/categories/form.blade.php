@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  <h1 class="mb-3">
    <i class="fas fa-tags"></i>
    {{ $category->exists ? 'Edit Kategori: ' . $category->name : 'Tambah Kategori Baru' }}
  </h1>

  <div class="card">
    <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
      @csrf
      @if($category->exists) @method('PUT') @endif

      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger">
            @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
          </div>
        @endif

        <div class="row">
          <div class="form-group col-md-8">
            <label>Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}"
                   class="form-control" required placeholder="Contoh: Kopi, Minuman, Makanan">
          </div>
          <div class="form-group col-md-4">
            <label>Slug (opsional)</label>
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                   class="form-control" placeholder="Kosongkan untuk auto-generate">
            <small class="form-text text-muted">Kode unik, huruf kecil + dash. Otomatis kalau kosong.</small>
          </div>
        </div>

        <div class="row">
          <div class="form-group col-md-3">
            <label>Ikon (emoji)</label>
            <input type="text" name="icon" value="{{ old('icon', $category->icon) }}"
                   class="form-control text-center" style="font-size:20px;" maxlength="4"
                   placeholder="☕">
            <small class="form-text text-muted">
              Contoh: ☕ 🧋 🍽️ 🍰 🍟 🥤 🍕 🍜 🍖 🥗 🍔 🍩 🧁 🍦
            </small>
          </div>
          <div class="form-group col-md-3">
            <label>Warna (hex)</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text" id="color-preview"
                      style="width:40px; background:{{ old('color', $category->color ?? '#cccccc') }};"></span>
              </div>
              <input type="text" name="color" id="color-input"
                     value="{{ old('color', $category->color) }}"
                     class="form-control" placeholder="#FF9800" maxlength="7">
            </div>
            <small class="form-text text-muted">Untuk highlight tab di menu.</small>
          </div>
          <div class="form-group col-md-3">
            <label>Urutan Tampil</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                   class="form-control" min="0" max="999">
            <small class="form-text text-muted">Angka kecil tampil duluan.</small>
          </div>
          <div class="form-group col-md-3">
            <label>&nbsp;</label>
            <div class="form-check mt-2">
              <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                     {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
              <label for="is_active" class="form-check-label">
                Aktif — tampilkan di menu customer
              </label>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label>Deskripsi (opsional)</label>
          <textarea name="description" rows="2" class="form-control" maxlength="500"
                    placeholder="Contoh: Aneka kopi kekinian dan klasik">{{ old('description', $category->description) }}</textarea>
        </div>
      </div>

      <div class="card-footer">
        <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <a href="{{ route('categories.index') }}" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<script>
// Live preview warna
document.getElementById('color-input').addEventListener('input', function() {
  const val = this.value || '#cccccc';
  document.getElementById('color-preview').style.background = val;
});
</script>
@endsection
