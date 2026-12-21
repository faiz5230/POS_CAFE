@extends('layouts.admin')

@section('content')
<div class="container py-3" style="max-width: 800px;">
  <h1 class="mb-3">⚙️ Pengaturan Sistem</h1>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible">
      {{ session('success') }}
      <button class="close" data-dismiss="alert">&times;</button>
    </div>
  @endif

  <form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf
    @method('PATCH')

    @foreach($settings as $setting)
      <div class="card mb-3">
        <div class="card-body">
          @if($setting->type === 'boolean')
            @php $isOn = ($setting->value === '1' || $setting->value === 'true'); @endphp
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input"
                     id="setting_{{ $setting->key }}"
                     name="settings[{{ $setting->key }}]"
                     value="1" {{ $isOn ? 'checked' : '' }}>
              <label class="custom-control-label" for="setting_{{ $setting->key }}">
                <strong>{{ $setting->label }}</strong>
                @if($isOn)
                  <span class="badge badge-success">AKTIF</span>
                @else
                  <span class="badge badge-secondary">NONAKTIF</span>
                @endif
              </label>
            </div>
            @if($setting->description)
              <small class="text-muted d-block mt-2">{{ $setting->description }}</small>
            @endif
            
            {{-- Warning khusus untuk strict_stock_mode --}}
            @if($setting->key === 'strict_stock_mode' && !$isOn)
              <div class="alert alert-warning mt-2 mb-0" style="font-size: 13px;">
                ⚠️ <strong>Mode Panik AKTIF</strong> — Order akan tetap jalan walaupun stok minus.
                Aktifkan kembali setelah stok di-update agar sistem inventory akurat.
              </div>
            @endif
          @else
            <label><strong>{{ $setting->label }}</strong></label>
            <input type="text" name="settings[{{ $setting->key }}]" 
                   value="{{ $setting->value }}" class="form-control">
            @if($setting->description)
              <small class="text-muted">{{ $setting->description }}</small>
            @endif
          @endif
        </div>
      </div>
    @endforeach

    <button type="submit" class="btn btn-primary btn-lg">
      <i class="fas fa-save"></i> Simpan Pengaturan
    </button>
    <a href="{{ url('/admin') }}" class="btn btn-secondary btn-lg">Batal</a>
  </form>
</div>
@endsection
