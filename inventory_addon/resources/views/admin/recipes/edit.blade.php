@extends('layouts.app')

@section('content')
<div class="container py-3" style="max-width: 900px;">
  <h1 class="mb-3">📜 Recipe: {{ $product->name }}</h1>
  <p class="text-muted">
    Setiap 1 produk "{{ $product->name }}" dijual = bahan-bahan di bawah akan dipotong dari stok.
  </p>

  @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <form action="{{ route('admin.recipes.update', $product) }}" method="POST">
    @csrf @method('PUT')

    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0">Bahan-bahan</h5>
        <button type="button" class="btn btn-sm btn-success" onclick="addRecipeRow()">
          <i class="fas fa-plus"></i> Tambah Bahan
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table m-0" id="recipeTable">
          <thead class="thead-light">
            <tr>
              <th style="width: 40%;">Bahan (Supplier Item)</th>
              <th style="width: 20%;">Quantity</th>
              <th style="width: 12%;">Satuan</th>
              <th style="width: 23%;">Catatan</th>
              <th style="width: 5%;"></th>
            </tr>
          </thead>
          <tbody id="recipeBody">
            @foreach($product->recipeItems as $idx => $r)
              <tr class="recipe-row">
                <td>
                  <select name="items[{{ $idx }}][supplier_item_id]" class="form-control item-select" onchange="onRecipeItemSelect(this)" required>
                    <option value="">— Pilih Bahan —</option>
                    @foreach($supplierItems as $i)
                      <option value="{{ $i->id }}" data-unit="{{ $i->unit }}" {{ $r->supplier_item_id == $i->id ? 'selected' : '' }}>
                        {{ $i->code }} · {{ $i->name }} ({{ $i->category->name ?? '' }})
                      </option>
                    @endforeach
                  </select>
                </td>
                <td>
                  <input type="number" name="items[{{ $idx }}][quantity]" value="{{ $r->quantity }}" step="0.0001" min="0.0001" class="form-control" required>
                </td>
                <td>
                  <span class="unit-display">{{ $r->supplierItem->unit ?? '-' }}</span>
                </td>
                <td>
                  <input type="text" name="items[{{ $idx }}][notes]" value="{{ $r->notes }}" class="form-control" placeholder="Opsional">
                </td>
                <td>
                  <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan Recipe</button>
    <a href="{{ route('admin.recipes.index') }}" class="btn btn-secondary">Batal</a>
  </form>
</div>

<script>
@php
    $supplierItemsForJs = $supplierItems->map(function($i) {
        return [
            'id'       => $i->id,
            'code'     => $i->code,
            'name'     => $i->name,
            'unit'     => $i->unit,
            'category' => $i->category->name ?? '',
        ];
    });
@endphp
const supplierItems = {!! $supplierItemsForJs->toJson() !!};

let recipeIdx = {{ $product->recipeItems->count() }};

function addRecipeRow() {
  const idx = recipeIdx++;
  const tr = document.createElement('tr');
  tr.className = 'recipe-row';
  tr.innerHTML = `
    <td>
      <select name="items[${idx}][supplier_item_id]" class="form-control item-select" onchange="onRecipeItemSelect(this)" required>
        <option value="">— Pilih Bahan —</option>
        ${supplierItems.map(i => `<option value="${i.id}" data-unit="${i.unit}">${i.code} · ${i.name} (${i.category})</option>`).join('')}
      </select>
    </td>
    <td><input type="number" name="items[${idx}][quantity]" step="0.0001" min="0.0001" class="form-control" required></td>
    <td><span class="unit-display">-</span></td>
    <td><input type="text" name="items[${idx}][notes]" class="form-control"></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>
  `;
  document.getElementById('recipeBody').appendChild(tr);
}

function onRecipeItemSelect(sel) {
  const opt = sel.selectedOptions[0];
  const unitDisplay = sel.closest('tr').querySelector('.unit-display');
  unitDisplay.textContent = opt?.dataset?.unit || '-';
}

@if($product->recipeItems->isEmpty())
addRecipeRow();
@endif
</script>
@endsection
