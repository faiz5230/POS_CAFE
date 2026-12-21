@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 600px;">
  <h1 class="mb-3">🔧 Adjust Stok: {{ $item->name }}</h1>

  <div class="alert alert-info">
    Stok saat ini: <strong>{{ rtrim(rtrim(number_format($item->current_stock, 3, '.', ','), '0'), '.') }} {{ $item->unit }}</strong>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
  @endif

  <form action="{{ route('admin.stock.adjust-save', $item) }}" method="POST">
    @csrf

    <div class="card mb-3">
      <div class="card-body">
        <div class="form-group">
          <label>Tipe Adjustment</label>
          <select name="type" class="form-control" required onchange="updateHelp(this)">
            <option value="usage">🍽️ Pemakaian (kurangi stok)</option>
            <option value="adjustment">🔧 Koreksi Manual</option>
            <option value="waste">🗑️ Rusak/Buang (kurangi stok)</option>
          </select>
        </div>

        <div class="form-group">
          <label>Quantity <span class="text-danger">*</span></label>
          <input type="number" step="0.001" name="quantity" class="form-control" required>
          <small class="form-text text-muted" id="qtyHelp">
            Untuk Pemakaian/Rusak: input nominal positif (otomatis dikurangi).
            Untuk Koreksi: input + (tambah) atau - (kurangi).
          </small>
        </div>

        <div class="form-group">
          <label>Catatan</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Misal: Pemakaian Dapur Kopi pagi, ada yang tumpah, dll"></textarea>
        </div>
      </div>
    </div>

    <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan Adjustment</button>
    <a href="{{ route('admin.stock.history', $item) }}" class="btn btn-secondary">Batal</a>
  </form>
</div>

<script>
function updateHelp(sel) {
  const help = document.getElementById('qtyHelp');
  if (sel.value === 'adjustment') {
    help.innerHTML = 'Input <strong>positif</strong> untuk tambah, <strong>negatif</strong> untuk kurangi.';
  } else {
    help.innerHTML = 'Input nominal <strong>positif</strong>, otomatis dikurangi dari stok.';
  }
}
</script>
@endsection
