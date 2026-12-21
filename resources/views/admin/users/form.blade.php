@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  <h1 class="mb-3">
    <i class="fas fa-user-{{ $user->exists ? 'edit' : 'plus' }}"></i>
    {{ $user->exists ? 'Edit User: ' . $user->first_name : 'Tambah User Baru' }}
  </h1>

  <div class="card">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
      @csrf
      @if($user->exists) @method('PUT') @endif

      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger">
            @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
          </div>
        @endif

        <div class="row">
          <div class="form-group col-md-6">
            <label>Nama Depan <span class="text-danger">*</span></label>
            <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}"
                   class="form-control" required>
          </div>
          <div class="form-group col-md-6">
            <label>Nama Belakang</label>
            <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}"
                   class="form-control">
          </div>
        </div>

        <div class="form-group">
          <label>Email <span class="text-danger">*</span></label>
          <input type="email" name="email" value="{{ old('email', $user->email) }}"
                 class="form-control" required>
          <small class="form-text text-muted">Email ini yang dipakai untuk login.</small>
        </div>

        <div class="form-group">
          <label>Role <span class="text-danger">*</span></label>
          <select name="role_id" class="form-control" required>
            <option value="">— Pilih Role —</option>
            @foreach($roles as $r)
              <option value="{{ $r->id }}"
                {{ old('role_id', $user->role_id) == $r->id ? 'selected' : '' }}>
                {{ $r->icon }} {{ $r->display_name }} — {{ $r->description }}
              </option>
            @endforeach
          </select>
        </div>

        <hr>

        <div class="row">
          <div class="form-group col-md-6">
            <label>
              Password
              @if(!$user->exists) <span class="text-danger">*</span> @endif
            </label>
            <input type="password" name="password" class="form-control"
                   {{ !$user->exists ? 'required' : '' }}
                   minlength="6" placeholder="{{ $user->exists ? 'Kosongkan kalau tidak ganti' : 'Minimal 6 karakter' }}">
          </div>
          <div class="form-group col-md-6">
            <label>
              Konfirmasi Password
              @if(!$user->exists) <span class="text-danger">*</span> @endif
            </label>
            <input type="password" name="password_confirmation" class="form-control"
                   {{ !$user->exists ? 'required' : '' }} minlength="6">
          </div>
        </div>

        <div class="form-group">
          <div class="form-check">
            <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                   {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
            <label for="is_active" class="form-check-label">
              Aktif — user bisa login
            </label>
          </div>
        </div>
      </div>

      <div class="card-footer">
        <button class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
@endsection
