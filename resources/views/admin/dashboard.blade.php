@extends('layouts.admin')
@section('title', 'Antrean Hari Ini')
@section('content')
<div class="row between wrap">
  <div><h1>Antrean Hari Ini</h1><div class="small muted">{{ now()->locale('id')->translatedFormat('l, j F Y') }} · diperbarui otomatis</div></div>
  <div class="row wrap">
    @include('partials.branch-picker')
    <button class="btn gold" onclick="document.getElementById('walkin').showModal()">+ Tambah Walk-in</button>
  </div>
</div>
@include('partials.flash')
<div id="live">@include('admin.partials.live')</div>

<dialog id="walkin">
  <form method="post" action="{{ route('admin.walkin', ['branch' => $branch->id]) }}" class="stack">
    @csrf
    <h2>Tambah walk-in</h2>
    <label class="field">Layanan<select name="service_id" required>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }} · {{ $s->priceLabel() }}</option>@endforeach</select></label>
    <label class="field">Kapster<select name="barber_id"><option value="">Siapa saja</option>@foreach ($barbers as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></label>
    <label class="field">Nama (opsional)<input type="text" name="customer_name" maxlength="60"></label>
    <label class="field">No. WhatsApp (opsional, untuk notifikasi)<input type="tel" name="customer_phone" placeholder="08xxxxxxxxxx"></label>
    <div class="row" style="justify-content:flex-end"><button type="button" class="btn line" onclick="this.closest('dialog').close()">Batal</button><button class="btn">Tambah</button></div>
  </form>
</dialog>
<dialog id="finish">
  <form method="post" class="stack" id="finishForm">
    @csrf
    <h2>Selesai — <span id="finishLabel"></span></h2>
    <label class="field">Total dibayar di kasir (Rp)<input type="number" name="final_price" id="finishPrice" min="0" step="1000"></label>
    <div class="small muted" id="finishNote"></div>
    <div class="row" style="justify-content:flex-end"><button type="button" class="btn line" onclick="this.closest('dialog').close()">Batal</button><button class="btn">Simpan</button></div>
  </form>
</dialog>
@endsection
@push('scripts')
<script>
function openFinish(url, label, price, paid) {
  document.getElementById('finishForm').action = url;
  document.getElementById('finishLabel').textContent = label;
  document.getElementById('finishPrice').value = price;
  document.getElementById('finishNote').textContent = paid > 0 ? 'Sudah dibayar online Rp' + Number(paid).toLocaleString('id-ID') + ' — tagih sisanya saja.' : '';
  document.getElementById('finish').showModal();
}
setInterval(async () => {
  if (document.querySelector('dialog[open]')) return;
  try { const r = await fetch('{{ route('admin.live', ['branch' => $branch->id]) }}'); if (r.ok) document.getElementById('live').innerHTML = await r.text(); } catch (e) {}
}, 15000);
</script>
@endpush
