@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="mb-3 d-print-none">
    <a href="{{ route('tables.index') }}" class="btn btn-secondary">
      <i class="fas fa-arrow-left"></i> Kembali
    </a>
    <button onclick="window.print()" class="btn btn-primary">
      <i class="fas fa-print"></i> Cetak
    </button>
    <form action="{{ route('tables.regenerate-qr', $table) }}" method="POST" class="d-inline"
          onsubmit="return confirm('Regenerate QR? QR code lama akan tidak berlaku.')">
      @csrf
      <button class="btn btn-warning">
        <i class="fas fa-sync"></i> Regenerate QR
      </button>
    </form>
  </div>

  {{-- Printable card --}}
  <div class="mx-auto text-center p-5" id="qr-card" style="max-width: 400px; background: #fff; border: 2px dashed #999; border-radius: 12px;">
    <h2 class="mb-1" style="color: #2E7D32;">{{ $setting->shop_name ?? 'Cafe Kami' }}</h2>
    <p class="text-muted mb-4" style="font-size: 14px;">Scan & Order</p>

    <div id="qrcode" class="d-flex justify-content-center my-4"></div>

    <h3 class="mb-1" style="font-weight: 700;">{{ $table->name }}</h3>
    <p class="text-muted" style="font-size: 13px;">Kode: {{ $table->code }}</p>

    <hr>
    <p style="font-size: 13px; color: #555;">
      <strong>Cara pesan:</strong><br>
      1. Buka kamera HP<br>
      2. Arahkan ke QR di atas<br>
      3. Pilih menu & kirim<br>
      4. Bayar di kasir setelah selesai
    </p>
    <p style="font-size: 10px; color: #999; margin-top: 10px; word-break: break-all;">
      {{ $table->self_order_url }}
    </p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
  const qr = qrcode(0, 'M');
  qr.addData("{{ $table->self_order_url }}");
  qr.make();
  document.getElementById('qrcode').innerHTML = qr.createImgTag(8, 4);
</script>

<style>
  @media print {
    body * { visibility: hidden; }
    #qr-card, #qr-card * { visibility: visible; }
    #qr-card {
      position: absolute; left: 50%; top: 20px;
      transform: translateX(-50%);
      border: 2px dashed #000 !important;
      box-shadow: none !important;
    }
    @page { size: A5; margin: 10mm; }
  }
</style>
@endsection
