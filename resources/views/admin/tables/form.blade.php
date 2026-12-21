@extends('layouts.admin')
@section('content')
<div class="container-fluid">
  <h1 class="mb-3">
    <i class="fas fa-chair"></i>
    {{ $table->exists ? 'Edit Meja: ' . $table->name : 'Tambah Meja Baru' }}
  </h1>

  <div class="card">
    <form method="POST" action="{{ $table->exists ? route('tables.update', $table) : route('tables.store') }}">
      @csrf
      @if($table->exists) @method('PUT') @endif

      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger">
            @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
          </div>
        @endif

        <div class="form-group">
          <label>Kode Meja <span class="text-danger">*</span></label>
          <input type="text" name="code" value="{{ old('code', $table->code) }}" class="form-control" required placeholder="Contoh: MEJA-01, VIP-02">
          <small class="form-text text-muted">Kode unik untuk identifikasi internal. Tidak terlihat customer.</small>
        </div>

        <div class="form-group">
          <label>Nama Meja <span class="text-danger">*</span></label>
          <input type="text" name="name" value="{{ old('name', $table->name) }}" class="form-control" required placeholder="Contoh: Meja 1, VIP Room A">
          <small class="form-text text-muted">Terlihat customer & staf.</small>
        </div>

        <div class="row">
          <div class="form-group col-md-6">
            <label>Kapasitas <span class="text-danger">*</span></label>
            <input type="number" name="capacity" value="{{ old('capacity', $table->capacity ?? 4) }}" class="form-control" min="1" max="50" required>
            <small class="form-text text-muted">Jumlah orang maksimal.</small>
          </div>
          <div class="form-group col-md-6">
            <label>Lokasi (opsional)</label>
            <input type="text" name="location" value="{{ old('location', $table->location) }}" class="form-control" placeholder="Indoor, Outdoor, Smoking Area">
          </div>
        </div>

        @if($table->exists)
          <div class="form-group">
            <label>Status Meja</label>
            <select name="status" class="form-control">
              <option value="available" {{ $table->status === 'available' ? 'selected' : '' }}>Tersedia</option>
              <option value="occupied" {{ $table->status === 'occupied' ? 'selected' : '' }}>Terpakai</option>
              <option value="reserved" {{ $table->status === 'reserved' ? 'selected' : '' }}>Direservasi</option>
              <option value="unavailable" {{ $table->status === 'unavailable' ? 'selected' : '' }}>Tidak Aktif</option>
            </select>
          </div>
        @endif

        <div class="form-check">
          <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                 {{ old('is_active', $table->is_active ?? true) ? 'checked' : '' }}>
          <label for="is_active" class="form-check-label">
            Aktifkan meja ini (bisa menerima pesanan via QR)
          </label>
        </div>
      </div>

      <div class="card-footer">
        <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <a href="{{ route('tables.index') }}" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
@endsection
