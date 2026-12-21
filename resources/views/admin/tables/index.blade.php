@extends('layouts.admin')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0"><i class="fas fa-chair"></i> Manajemen Meja</h1>
    <a href="{{ route('tables.create') }}" class="btn btn-primary">
      <i class="fas fa-plus"></i> Tambah Meja
    </a>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="card">
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="thead-light">
          <tr>
            <th>Kode</th>
            <th>Nama Meja</th>
            <th class="text-center">Kapasitas</th>
            <th>Lokasi</th>
            <th class="text-center">Status</th>
            <th class="text-center">Aktif</th>
            <th class="text-center" style="width:200px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($tables as $t)
            <tr>
              <td><code>{{ $t->code }}</code></td>
              <td><strong>{{ $t->name }}</strong></td>
              <td class="text-center">{{ $t->capacity }} org</td>
              <td>{{ $t->location ?? '-' }}</td>
              <td class="text-center">
                @switch($t->status)
                  @case('available')
                    <span class="badge badge-success">Tersedia</span> @break
                  @case('occupied')
                    <span class="badge badge-warning">Terpakai</span> @break
                  @case('reserved')
                    <span class="badge badge-info">Direservasi</span> @break
                  @case('unavailable')
                    <span class="badge badge-dark">Tidak Aktif</span> @break
                @endswitch
              </td>
              <td class="text-center">
                @if($t->is_active)
                  <i class="fas fa-check text-success"></i>
                @else
                  <i class="fas fa-times text-danger"></i>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('tables.qr', $t) }}" class="btn btn-sm btn-info" title="Lihat & Print QR">
                  <i class="fas fa-qrcode"></i>
                </a>
                <a href="{{ route('tables.edit', $t) }}" class="btn btn-sm btn-warning" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <form action="{{ route('tables.destroy', $t) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Hapus meja {{ $t->name }}?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger" title="Hapus">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center py-5 text-muted">
              Belum ada meja. Klik <em>Tambah Meja</em> untuk mulai.
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $tables->links() }}</div>
</div>
@endsection
