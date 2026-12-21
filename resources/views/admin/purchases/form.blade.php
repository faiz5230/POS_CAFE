@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 1100px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="m-0">
        Pembelian Baru
        @switch($mode)
          @case('predefined') <small class="badge badge-success">📋 Dari Daftar Item</small> @break
          @case('manual') <small class="badge badge-warning">✍️ Input Manual</small> @break
          @case('invoice_upload') <small class="badge badge-info">📷 Upload Nota</small> @break
        @endswitch
      </h1>
    </div>
    <a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary">← Batal</a>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
  @endif

  <form action="{{ route('admin.purchases.store') }}" method="POST" enctype="multipart/form-data" id="purchaseForm">
    @csrf
    <input type="hidden" name="input_mode" value="{{ $mode }}">

    {{-- HEADER --}}
    <div class="card mb-3">
      <div class="card-header"><h5 class="m-0">Header Pembelian</h5></div>
      <div class="card-body">
        <div class="row">
          <div class="form-group col-md-3">
            <label>Tanggal <span class="text-danger">*</span></label>
            <input type="date" name="purchase_date" value="{{ old('purchase_date', today()->toDateString()) }}" class="form-control" required>
          </div>
          <div class="form-group col-md-5">
            <label>Supplier <span class="text-danger">*</span></label>
            <select name="supplier_id" class="form-control" required>
              <option value="">— Pilih Supplier —</option>
              @foreach($suppliers as $s)
                <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-4">
            <label>No Nota Supplier</label>
            <input type="text" name="invoice_number" value="{{ old('invoice_number') }}" class="form-control" placeholder="Opsional">
          </div>
        </div>

        @if($mode === 'invoice_upload')
          <div class="form-group">
            <label>Upload Foto Nota <span class="text-danger">*</span></label>
            <input type="file" name="invoice_image" accept="image/*" class="form-control-file" required>
            <small class="text-muted">Foto sebagai bukti, item tetap diinput manual di bawah.</small>
          </div>
        @endif
      </div>
    </div>

    {{-- ITEMS --}}
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0">Item-Item</h5>
        <button type="button" class="btn btn-sm btn-success" onclick="addRow()">
          <i class="fas fa-plus"></i> Tambah Baris
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table m-0" id="itemsTable">
          <thead class="thead-light">
            <tr>
              <th style="width: 35%;">Item</th>
              <th style="width: 12%;">Satuan</th>
              <th style="width: 13%;">Qty</th>
              <th style="width: 17%;">Harga/Unit</th>
              <th style="width: 18%;" class="text-right">Subtotal</th>
              <th style="width: 5%;"></th>
            </tr>
          </thead>
          <tbody id="itemsBody">
            {{-- Default 1 baris --}}
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4" class="text-right"><strong>Subtotal:</strong></td>
              <td class="text-right"><strong id="subtotalDisplay">Rp 0</strong></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    {{-- TOTAL --}}
    <div class="card mb-3">
      <div class="card-body">
        <div class="row">
          <div class="form-group col-md-4">
            <label>Diskon (Rp)</label>
            <input type="number" name="discount" value="0" step="1" min="0" class="form-control" id="discountInput" oninput="recalcTotal()">
          </div>
          <div class="form-group col-md-4">
            <label>Pajak (Rp)</label>
            <input type="number" name="tax" value="0" step="1" min="0" class="form-control" id="taxInput" oninput="recalcTotal()">
          </div>
          <div class="form-group col-md-4">
            <label>Total Akhir</label>
            <h3 class="text-primary" id="totalDisplay">Rp 0</h3>
          </div>
        </div>

        <div class="row">
          <div class="form-group col-md-4">
            <label>Metode Pembayaran</label>
            <select name="payment_method" class="form-control">
              <option value="">— Pilih —</option>
              <option value="cash">💵 Cash</option>
              <option value="transfer">🏦 Transfer</option>
              <option value="credit_term">📝 Credit Term</option>
            </select>
          </div>
          <div class="form-group col-md-4">
            <label>Jatuh Tempo (kalau credit)</label>
            <input type="date" name="due_date" class="form-control">
          </div>
        </div>

        <div class="form-group">
          <label>Catatan</label>
          <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" name="submit_action" value="save_draft" class="btn btn-secondary btn-lg flex-grow-1 mr-2">
        💾 Simpan Draft
      </button>
      <button type="submit" name="submit_action" value="submit_approval" class="btn btn-primary btn-lg flex-grow-1">
        📤 Submit untuk Approval
      </button>
    </div>
  </form>
</div>

<script>
const isPredefined = '{{ $mode }}' === 'predefined';
@php
    $itemsForJs = $items->map(function($i) {
        return [
            'id'       => $i->id,
            'code'     => $i->code,
            'name'     => $i->name,
            'unit'     => $i->unit,
            'price'    => (float) $i->avg_price,
            'category' => $i->category->name ?? '',
            'sub'      => $i->subcategory->name ?? '',
        ];
    });
@endphp
const supplierItems = {!! $itemsForJs->toJson() !!};

let rowCount = 0;

function addRow() {
  const idx = rowCount++;
  const tr = document.createElement('tr');
  tr.className = 'item-row';
  
  const itemSelectHtml = isPredefined ? `
    <select name="items[${idx}][supplier_item_id]" class="form-control item-select" onchange="onItemSelect(this, ${idx})" required>
      <option value="">— Pilih Item —</option>
      ${supplierItems.map(i => `<option value="${i.id}" data-name="${i.name}" data-unit="${i.unit}" data-price="${i.price}">${i.code} · ${i.name} (${i.category})</option>`).join('')}
    </select>
    <input type="hidden" name="items[${idx}][item_name]" class="item-name-hidden">
  ` : `
    <input type="text" name="items[${idx}][item_name]" class="form-control" placeholder="Nama item" required>
  `;

  tr.innerHTML = `
    <td>${itemSelectHtml}</td>
    <td>
      <input type="text" name="items[${idx}][unit]" class="form-control unit-input" placeholder="kg, liter, dll" required>
    </td>
    <td>
      <input type="number" name="items[${idx}][quantity]" step="0.001" min="0.001" class="form-control qty-input" oninput="recalcRow(this)" required>
    </td>
    <td>
      <input type="number" name="items[${idx}][unit_price]" step="1" min="0" class="form-control price-input" oninput="recalcRow(this)" required>
    </td>
    <td class="text-right subtotal-cell">Rp 0</td>
    <td>
      <button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)"><i class="fas fa-trash"></i></button>
    </td>
  `;
  document.getElementById('itemsBody').appendChild(tr);
}

function onItemSelect(select, idx) {
  const opt = select.selectedOptions[0];
  if (!opt || !opt.value) return;
  const tr = select.closest('tr');
  tr.querySelector('.unit-input').value = opt.dataset.unit;
  tr.querySelector('.price-input').value = opt.dataset.price;
  const nameHidden = tr.querySelector('.item-name-hidden');
  if (nameHidden) nameHidden.value = opt.dataset.name;
  recalcRow(tr.querySelector('.qty-input'));
}

function recalcRow(input) {
  const tr = input.closest('tr');
  const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
  const price = parseFloat(tr.querySelector('.price-input').value) || 0;
  const subtotal = qty * price;
  tr.querySelector('.subtotal-cell').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
  recalcTotal();
}

function recalcTotal() {
  let subtotal = 0;
  document.querySelectorAll('.item-row').forEach(tr => {
    const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
    const price = parseFloat(tr.querySelector('.price-input').value) || 0;
    subtotal += qty * price;
  });
  document.getElementById('subtotalDisplay').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');

  const discount = parseFloat(document.getElementById('discountInput').value) || 0;
  const tax = parseFloat(document.getElementById('taxInput').value) || 0;
  const total = subtotal - discount + tax;
  document.getElementById('totalDisplay').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function removeRow(btn) {
  btn.closest('tr').remove();
  recalcTotal();
}

// Tambah default 1 baris
addRow();
</script>
@endsection
