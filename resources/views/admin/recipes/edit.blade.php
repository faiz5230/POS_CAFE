@extends('layouts.admin')

@section('content')
<div class="container py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">📝 Recipe — {{ $product->name }}</h1>
      <small class="text-muted">Setup bahan & qty per 1 unit produk</small>
    </div>
    <a href="{{ route('admin.recipes.index') }}" class="btn btn-secondary">← Kembali</a>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  <div class="alert alert-info">
    <strong>💡 Cara Kerja:</strong>
    <ul class="mb-0 mt-1">
      <li>Setiap produk bisa punya beberapa bahan</li>
      <li>Qty yang Anda input adalah <strong>untuk 1 produk</strong>. Misal 1 Cappuccino butuh 18 gr kopi beans.</li>
      <li>Anda boleh pakai unit apa saja yang sesuai jenis bahan (gr, kg, ons untuk berat; ml, liter, sdm untuk cair).</li>
      <li>Sistem akan otomatis konversi & deduct stok saat ada order.</li>
    </ul>
  </div>

  <form action="{{ route('admin.recipes.update', $product) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="card">
      <div class="card-header">
        <button type="button" class="btn btn-success btn-sm" onclick="addRecipeRow()">
          <i class="fas fa-plus"></i> Tambah Bahan
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table m-0">
          <thead class="thead-light">
            <tr>
              <th style="width: 35%;">Bahan</th>
              <th style="width: 15%;">Qty</th>
              <th style="width: 15%;">Unit</th>
              <th>Catatan</th>
              <th style="width: 50px;"></th>
            </tr>
          </thead>
          <tbody id="recipeBody">
            @forelse($product->recipeItems as $idx => $r)
              <tr class="recipe-row">
                <td>
                  <select name="items[{{ $idx }}][supplier_item_id]" class="form-control item-select"
                          onchange="onItemSelect(this)" required>
                    <option value="">— Pilih Bahan —</option>
                    @foreach($supplierItems as $i)
                      <option value="{{ $i->id }}"
                              data-base-unit="{{ $i->base_unit }}"
                              data-unit-group="{{ $i->unit_group }}"
                              data-master-unit="{{ $i->unit }}"
                              {{ $r->supplier_item_id == $i->id ? 'selected' : '' }}>
                        {{ $i->code }} · {{ $i->name }} (stok: {{ $i->current_stock }} {{ $i->unit }})
                      </option>
                    @endforeach
                  </select>
                </td>
                <td>
                  <input type="number" name="items[{{ $idx }}][quantity]"
                         value="{{ $r->quantity }}"
                         step="0.0001" min="0.0001" class="form-control" required>
                </td>
                <td>
                  <select name="items[{{ $idx }}][unit_input]" class="form-control unit-select" required>
                    <option value="">— Pilih Unit —</option>
                  </select>
                </td>
                <td>
                  <input type="text" name="items[{{ $idx }}][notes]"
                         value="{{ $r->notes }}" class="form-control">
                </td>
                <td>
                  <button type="button" class="btn btn-sm btn-danger"
                          onclick="this.closest('tr').remove()">
                    <i class="fas fa-trash"></i>
                  </button>
                </td>
              </tr>
              <script>
                window.__preselectUnit = window.__preselectUnit || [];
                window.__preselectUnit.push({ idx: {{ $idx }}, unit: '{{ $r->unit_input ?? '' }}' });
              </script>
            @empty
              {{-- empty fallback handled via JS addRecipeRow on load --}}
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan Recipe</button>
      <a href="{{ route('admin.recipes.index') }}" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<script>
@php
    $itemsJs = $supplierItems->map(function($i) {
        return [
            'id'         => $i->id,
            'code'       => $i->code,
            'name'       => $i->name,
            'unit'       => $i->unit,
            'base_unit'  => $i->base_unit,
            'unit_group' => $i->unit_group,
            'stock'      => (float) $i->current_stock,
        ];
    });
    
    $unitsByGroup = $unitConversions->groupBy('group')->map(function($units) {
        return $units->map(function($u) {
            return ['code' => $u->unit_code, 'name' => $u->unit_name, 'factor' => (float) $u->factor];
        })->values();
    });
@endphp

const supplierItems = {!! $itemsJs->toJson() !!};
const unitsByGroup  = {!! $unitsByGroup->toJson() !!};

let recipeIdx = {{ $product->recipeItems->count() }};

function getUnitsForGroup(group) {
  return unitsByGroup[group] || [];
}

function buildUnitOptions(group, selected = '') {
  const units = getUnitsForGroup(group);
  let html = '<option value="">— Pilih Unit —</option>';
  units.forEach(u => {
    const sel = u.code === selected ? 'selected' : '';
    html += `<option value="${u.code}" ${sel}>${u.code} · ${u.name}</option>`;
  });
  return html;
}

function onItemSelect(selectEl) {
  const opt = selectEl.selectedOptions[0];
  const group = opt?.dataset?.unitGroup;
  const masterUnit = opt?.dataset?.masterUnit;
  const unitSelect = selectEl.closest('tr').querySelector('.unit-select');
  if (!group || !unitSelect) return;
  unitSelect.innerHTML = buildUnitOptions(group, masterUnit);
}

function addRecipeRow() {
  const idx = recipeIdx++;
  let optionsHtml = '<option value="">— Pilih Bahan —</option>';
  supplierItems.forEach(i => {
    optionsHtml += `<option value="${i.id}" data-base-unit="${i.base_unit}" data-unit-group="${i.unit_group}" data-master-unit="${i.unit}">${i.code} · ${i.name} (stok: ${i.stock} ${i.unit})</option>`;
  });

  const tr = document.createElement('tr');
  tr.className = 'recipe-row';
  tr.innerHTML = `
    <td>
      <select name="items[${idx}][supplier_item_id]" class="form-control item-select" onchange="onItemSelect(this)" required>
        ${optionsHtml}
      </select>
    </td>
    <td><input type="number" name="items[${idx}][quantity]" step="0.0001" min="0.0001" class="form-control" required></td>
    <td>
      <select name="items[${idx}][unit_input]" class="form-control unit-select" required>
        <option value="">— Pilih Bahan dulu —</option>
      </select>
    </td>
    <td><input type="text" name="items[${idx}][notes]" class="form-control"></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>
  `;
  document.getElementById('recipeBody').appendChild(tr);
}

// Initial setup: pre-fill unit dropdowns untuk recipe items existing
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.recipe-row').forEach((row, i) => {
    const itemSelect = row.querySelector('.item-select');
    const unitSelect = row.querySelector('.unit-select');
    if (itemSelect && itemSelect.value) {
      const opt = itemSelect.selectedOptions[0];
      const group = opt.dataset.unitGroup;
      const presel = (window.__preselectUnit || []).find(p => p.idx === i);
      const selectedUnit = presel ? presel.unit : opt.dataset.masterUnit;
      if (group) unitSelect.innerHTML = buildUnitOptions(group, selectedUnit);
    }
  });

  // Kalau belum ada recipe, auto-add 1 row
  if (document.querySelectorAll('.recipe-row').length === 0) {
    addRecipeRow();
  }
});
</script>
@endsection
