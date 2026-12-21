@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 1000px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0">📋 Kategori Item Supplier</h1>
    <button class="btn btn-primary" onclick="$('#newCatModal').modal('show')">
      <i class="fas fa-plus"></i> Tambah Kategori
    </button>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  @foreach($categories as $cat)
    <div class="card mb-3">
      <div class="card-header" style="background: {{ $cat->color ?? '#6c757d' }}; color: #fff;">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="m-0">
            {{ $cat->icon }} {{ $cat->name }}
            <small>({{ $cat->subcategories->count() }} sub-kategori)</small>
          </h5>
          <div>
            <button class="btn btn-sm btn-light" onclick="$('#subModal-{{ $cat->id }}').modal('show')">
              <i class="fas fa-plus"></i> Sub-Kategori
            </button>
            <form action="{{ route('admin.supplier-categories.destroy-cat', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori?')">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-light"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
      </div>
      <div class="card-body">
        @if($cat->subcategories->isEmpty())
          <p class="text-muted text-center m-0">Belum ada sub-kategori.</p>
        @else
          <div class="row">
            @foreach($cat->subcategories as $sub)
              <div class="col-md-4 col-6 mb-2">
                <div class="border p-2 rounded d-flex justify-content-between align-items-center">
                  <div>
                    <strong>{{ $sub->icon }} {{ $sub->name }}</strong>
                    @if($sub->kitchenCategory)
                      <br><small class="text-muted">→ {{ $sub->kitchenCategory->name }}</small>
                    @endif
                  </div>
                  <form action="{{ route('admin.supplier-categories.destroy-sub', $sub) }}" method="POST" onsubmit="return confirm('Hapus?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-link text-danger"><i class="fas fa-times"></i></button>
                  </form>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    {{-- Modal Sub-Kategori --}}
    <div class="modal fade" id="subModal-{{ $cat->id }}">
      <div class="modal-dialog">
        <form action="{{ route('admin.supplier-categories.store-sub', $cat) }}" method="POST">
          @csrf
          <div class="modal-content">
            <div class="modal-header">
              <h5>Tambah Sub-Kategori di {{ $cat->name }}</h5>
              <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
              <div class="form-group">
                <label>Nama</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="form-group">
                <label>Icon</label>
                <input type="text" name="icon" class="form-control" placeholder="🍽️">
              </div>
              <div class="form-group">
                <label>Link ke Kategori Dapur (opsional)</label>
                <select name="kitchen_category_id" class="form-control">
                  <option value="">— Tidak Spesifik —</option>
                  @foreach(App\Models\Category::active()->ordered()->get() as $kc)
                    <option value="{{ $kc->id }}">{{ $kc->icon }} {{ $kc->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <button class="btn btn-primary">Simpan</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  @endforeach
</div>

{{-- Modal New Category --}}
<div class="modal fade" id="newCatModal">
  <div class="modal-dialog">
    <form action="{{ route('admin.supplier-categories.store-cat') }}" method="POST">
      @csrf
      <div class="modal-content">
        <div class="modal-header"><h5>Tambah Kategori Utama</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
          <div class="form-group"><label>Nama</label><input type="text" name="name" class="form-control" required></div>
          <div class="form-group"><label>Icon</label><input type="text" name="icon" class="form-control" placeholder="📦"></div>
          <div class="form-group"><label>Color</label><input type="color" name="color" value="#6c757d" class="form-control"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
      </div>
    </form>
  </div>
</div>
@endsection
