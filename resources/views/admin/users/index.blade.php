@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0"><i class="fas fa-users"></i> Manajemen User</h1>
    <a href="{{ route('users.create') }}" class="btn btn-primary">
      <i class="fas fa-plus"></i> Tambah User
    </a>
  </div>

  {{-- Summary per Role --}}
  <div class="row mb-3">
    @foreach($roles as $role)
      @php
        $count = \App\Models\User::where('role_id', $role->id)->count();
      @endphp
      <div class="col-md-2 col-6 mb-2">
        <div class="small-box" style="background: {{ $role->color ?? '#6c757d' }}; color: white;">
          <div class="inner text-center p-3">
            <div style="font-size: 28px;">{{ $role->icon ?: '👤' }}</div>
            <h4 class="mb-0" style="color: white;">{{ $count }}</h4>
            <small>{{ $role->display_name }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
  @endif

  <div class="card">
    <div class="card-header">
      <form method="GET" class="form-inline">
        <input type="text" name="search" value="{{ request('search') }}"
               class="form-control mr-2" placeholder="🔍 Cari nama / email..." style="width: 250px;">
        <select name="role_id" class="form-control mr-2" onchange="this.form.submit()">
          <option value="">— Semua Role —</option>
          @foreach($roles as $r)
            <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>
              {{ $r->icon }} {{ $r->display_name }}
            </option>
          @endforeach
        </select>
        <button class="btn btn-primary">Filter</button>
        @if(request()->hasAny(['search', 'role_id']))
          <a href="{{ route('users.index') }}" class="btn btn-link">Reset</a>
        @endif
      </form>
    </div>

    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="thead-light">
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>Role</th>
            <th class="text-center">Status</th>
            <th class="text-center" style="width:160px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($users as $u)
            <tr>
              <td>
                <strong>{{ $u->first_name }} {{ $u->last_name }}</strong>
                @if($u->id === auth()->id())
                  <span class="badge badge-info">Anda</span>
                @endif
              </td>
              <td>{{ $u->email }}</td>
              <td>
                @if($u->role)
                  <span class="badge" style="background: {{ $u->role->color ?? '#6c757d' }}; color: white; font-size: 12px; padding: 5px 8px;">
                    {{ $u->role->icon }} {{ $u->role->display_name }}
                  </span>
                @else
                  <span class="badge badge-secondary">Tanpa Role</span>
                @endif
              </td>
              <td class="text-center">
                @if($u->is_active)
                  <span class="badge badge-success">Aktif</span>
                @else
                  <span class="badge badge-danger">Nonaktif</span>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-warning">
                  <i class="fas fa-edit"></i>
                </a>
                @if($u->id !== auth()->id())
                  <form action="{{ route('users.toggle-active', $u) }}" method="POST" class="d-inline">
                    @csrf
                    <button class="btn btn-sm {{ $u->is_active ? 'btn-secondary' : 'btn-success' }}"
                            title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                      <i class="fas fa-{{ $u->is_active ? 'lock' : 'unlock' }}"></i>
                    </button>
                  </form>
                  <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Hapus user {{ $u->first_name }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center py-5 text-muted">
              Tidak ada user yang cocok.
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $users->appends(request()->query())->links() }}</div>
</div>
@endsection
