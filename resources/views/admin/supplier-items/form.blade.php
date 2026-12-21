@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 800px;">
  <h1 class="mb-3">{{ $item->exists ? 'Edit' : 'Tambah' }} Item Supplier</h1>

  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  <form action="{{ $item->exists ? route('admin.supplier-items.update', $item) : route('admin.supplier-items.store') }}" method="POST">
    @csrf
    @if($item->exists) @method('PUT') @endif

    <div class="card mb-3">
      <div class="card-header"><h5 class="m-0">Informasi Dasar</h5></div>
      <div class="card-body">
        <div class="row">
          <div class="form-group col-md-4">
            <label>Kode <span class="text-danger">*</span></label>
            <input type="text" name="code" value="{{ old('code', $item->code) }}" class="form-control" required>
            <small class="text-muted">Misal: BD-CF-001</small>
          </div>
          <div class="form-group col-md-8">
            <label>Nama Item <span class="text-danger">*</span></label>
            <input type="text" name="name" value="{{ old('name', $item->name) }}" class="form-control" required>
          </div>
        </div>

        <div class="form-group">
          <label>Deskripsi (opsional)</label>
          <textarea name="description" class="form-control" rows="2">{{ old('description', $item->description) }}</textarea>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><h5 class="m-0">Kategori & Supplier</h5></div>
      <div class="card-body">
        <div class="row">
          <div class="form-group col-md-6">
            <label>Kategori Utama <span class="text-danger">*</span></label>
            <select name="supplier_category_id" id="categorySelect" class="form-control" required>
              <option value="">— Pilih —</option>
              @foreach($categories as $c)
                <option value="{{ $c->id }}" {{ old('supplier_category_id', $item->supplier_category_id) == $c->id ? 'selected' : '' }}>
                  {{ $c->icon }} {{ $c->name }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-6">
            <label>Sub-Kategori (Per Dapur)</label>
            <select name="supplier_subcategory_id" id="subcategorySelect" class="form-control">
              <option value="">— Tidak Spesifik —</option>
              @foreach($subcategories as $s)
                <option value="{{ $s->id }}" data-parent="{{ $s->supplier_category_id }}"
                        {{ old('supplier_subcategory_id', $item->supplier_subcategory_id) == $s->id ? 'selected' : '' }}>
                  {{ $s->icon }} {{ $s->name }}
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="form-group">
          <label>Default Supplier (opsional)</label>
          <select name="supplier_id" class="form-control">
            <option value="">— Belum Tentu —</option>
            @foreach($suppliers as $s)
              <option value="{{ $s->id }}" {{ old('supplier_id', $item->supplier_id) == $s->id ? 'selected' : '' }}>
                {{ $s->name }}
              </option>
            @endforeach
          </select>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><h5 class="m-0">Satuan & Stok</h5></div>
      <div class="card-body">
        <div class="row">
          <div class="form-group col-md-4">
            <label>Satuan <span class="text-danger">*</span></label>
            <select name="unit" class="form-control" required>
              @foreach(['kg','gram','liter','ml','pcs','box','pack','lusin','galon','botol','sachet'] as $u)
                <option value="{{ $u }}" {{ old('unit', $item->unit) == $u ? 'selected' : '' }}>{{ $u }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-8">
            <label>Label Satuan (opsional)</label>
            <input type="text" name="unit_label" value="{{ old('unit_label', $item->unit_label) }}" class="form-control" placeholder="Misal: Kemasan 5kg, Box isi 24">
          </div>
        </div>

        <div class="row">
          <div class="form-group col-md-3">
            <label>Stok Saat Ini <span class="text-danger">*</span></label>
            <input type="number" step="0.001" name="current_stock" value="{{ old('current_stock', $item->current_stock ?? 0) }}" class="form-control" required min="0">
          </div>
          <div class="form-group col-md-3">
            <label>Min Stok <span class="text-danger">*</span></label>
            <input type="number" step="0.001" name="min_stock" value="{{ old('min_stock', $item->min_stock ?? 0) }}" class="form-control" required min="0">
            <small class="text-muted">Alert kalau di bawah ini</small>
          </div>
          <div class="form-group col-md-3">
            <label>Max Stok</label>
            <input type="number" step="0.001" name="max_stock" value="{{ old('max_stock', $item->max_stock) }}" class="form-control" min="0">
          </div>
          <div class="form-group col-md-3">
            <label>Harga Rata² <span class="text-danger">*</span></label>
            <input type="number" step="1" name="avg_price" value="{{ old('avg_price', $item->avg_price ?? 0) }}" class="form-control" required min="0">
          </div>
        </div>
      </div>
    </div>

    <div class="form-group">
      <div class="form-check">
        <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input" {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }}>
        <label for="is_active" class="form-check-label">Aktif</label>
      </div>
    </div>

    <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
    <a href="{{ route('admin.supplier-items.index') }}" class="btn btn-secondary">Batal</a>
  </form>
</div>

<script>
  // Cascade dropdown: filter sub berdasarkan kategori
  const catSel = document.getElementById('categorySelect');
  const subSel = document.getElementById('subcategorySelect');
  const allSubs = Array.from(subSel.options).slice(1);

  catSel.addEventListener('change', function() {
    const parentId = this.value;
    subSel.innerHTML = '<option value="">— Tidak Spesifik —</option>';
    allSubs.forEach(opt => {
      if (!parentId || opt.dataset.parent === parentId) {
        subSel.appendChild(opt.cloneNode(true));
      }
    });
  });
  // Trigger initial filter
  catSel.dispatchEvent(new Event('change'));
</script>
@endsection
