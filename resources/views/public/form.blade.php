@extends('layouts.public')
@section('title', $branch->name)
@section('content')
@php($isBooking = $mode === 'booking')
<header class="topbar">
  <a class="back" href="{{ route('home') }}" aria-label="Kembali">‹</a>
  <div class="grow"><h2>{{ $isBooking ? 'Booking Jam' : 'Ambil Antrean' }}</h2><div class="small muted">{{ $isBooking ? 'Pilih layanan, kapster & jam' : 'Isi sekali, langsung dapat nomor' }}</div></div>
</header>
<form method="post" action="{{ $isBooking ? route('booking.store', $branch) : route('queue.store', $branch) }}" class="content" style="padding-top:4px" id="orderForm">
  @csrf
  @include('partials.flash')

  <div class="card dark row between" style="padding:12px 14px">
    <div><div class="eyebrow" style="font-size:10px">Cabang</div><div class="serif" style="font-weight:700;color:var(--cream)">{{ $branch->name }}</div></div>
    @if ($branches->count() > 1)
      <select onchange="location.href=this.value" style="width:auto;padding:6px 8px;font-size:13px;background:var(--navy2);color:var(--gold);border:0">
        @foreach ($branches as $b)<option value="{{ route('branch.form', [$b, 'mode' => $mode]) }}" @selected($b->id === $branch->id)>{{ $b->name }}</option>@endforeach
      </select>
    @endif
  </div>

  <div class="seg">
    @if ($branch->queue_enabled)
      <a href="{{ route('branch.form', $branch) }}" class="{{ $isBooking ? '' : 'on' }}"><b>Antre sekarang</b><small>{{ $summary['waiting'] }} menunggu · tanpa DP</small></a>
    @endif
    @if ($branch->booking_enabled)
      <a href="{{ route('branch.form', [$branch, 'mode' => 'booking']) }}" class="{{ $isBooking ? 'on' : '' }}"><b>Pilih jam</b><small class="gold">DP {{ rupiah($branch->dp_amount) }}</small></a>
    @else
      <span class="off"><b>Pilih jam</b><small>Belum aktif di cabang ini</small></span>
    @endif
  </div>

  <section class="stack" style="--g:10px">
    <h3>Pilih layanan</h3>
    @foreach ($services as $s)
      <label class="opt">
        <input type="radio" name="service_id" value="{{ $s->id }}" data-price="{{ $s->price }}" data-name="{{ $s->name }}" @checked(old('service_id', $services->first()->id) == $s->id) required>
        <span class="radio"></span>
        <span class="grow"><b style="font-weight:600">{{ $s->name }}</b><br><span class="small muted">{{ $s->description }} · {{ $s->duration_minutes }} mnt</span></span>
        <span class="price">{{ $s->priceLabel() }}</span>
      </label>
    @endforeach
  </section>

  <section class="stack" style="--g:12px">
    <h3>Pilih kapster</h3>
    <div class="barbers">
      @unless ($isBooking)
        <label class="barber"><input type="radio" name="barber_id" value="" @checked(! old('barber_id'))><span class="av">✦</span><span>Siapa saja</span></label>
      @endunless
      @foreach ($barbers as $i => $br)
        <label class="barber"><input type="radio" name="barber_id" value="{{ $br->id }}" @checked(old('barber_id') == $br->id || ($isBooking && ! old('barber_id') && $i === 0)) {{ $isBooking ? 'required' : '' }}><span class="av">{{ $br->initial() }}</span><span>{{ $br->name }}</span></label>
      @endforeach
    </div>
    @unless ($isBooking)<div class="small muted">"Siapa saja" = dilayani kapster pertama yang kosong (paling cepat).</div>@endunless
  </section>

  @if ($isBooking)
    <section class="stack" style="--g:10px">
      <h3>Tanggal</h3>
      <div class="dates {{ count($dates) > 5 ? 'scroll' : '' }}">
        @foreach ($dates as $i => $d)
          <label class="date"><input type="radio" name="date" value="{{ $d->toDateString() }}" @checked(old('date', $dates[0]->toDateString()) === $d->toDateString())><small>{{ $d->locale('id')->isoFormat('ddd') }}</small><b>{{ $d->format('j') }}</b></label>
        @endforeach
      </div>
    </section>
    <section class="stack" style="--g:10px">
      <div class="row between"><h3>Jam tersedia</h3><span class="small gold" id="slotBarber"></span></div>
      <div class="slots" id="slots"><div class="small muted">Memuat jam…</div></div>
    </section>
  @endif

  <section class="stack" style="--g:14px">
    <h3>Data kamu</h3>
    <label class="field">Nama<input type="text" name="customer_name" value="{{ old('customer_name') }}" placeholder="Contoh: Budi" required maxlength="60" autocomplete="name"></label>
    <label class="field">Nomor WhatsApp
      <span class="prefix"><span>+62</span><input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="812 3456 7890" required inputmode="tel" autocomplete="tel"></span>
      <span class="small muted" style="font-weight:400">Untuk kirim tiket & pengingat giliran.</span>
    </label>
    <label class="check"><input type="checkbox" name="wa_opt_in" value="1" @checked(old('wa_opt_in', true))>
      {{ $isBooking ? 'Kirim konfirmasi & pengingat jadwal lewat WhatsApp' : 'Kabari saya lewat WhatsApp saat tinggal '.$branch->notify_when_ahead.' antrean lagi' }}</label>
  </section>

  <div class="small muted center">
    @if ($isBooking)
      Toleransi telat {{ $branch->late_tolerance_minutes }} menit. DP hangus jika tidak datang. Bayar penuh bisa ganti jadwal 1x.
    @else
      Datang ke cabang sebelum nomormu dipanggil. Nomor yang dipanggil {{ config('kingsman.max_calls') }} kali tapi tidak hadir akan dilewati.
    @endif
  </div>
</form>
<div class="bottombar">
  <div class="grow"><div class="small muted" id="sumName">–</div><div class="serif" style="font-weight:700;font-size:17px" id="sumPrice">–</div></div>
  <button class="btn" form="orderForm" type="submit" id="submitBtn">{{ $isBooking ? 'Lanjut Bayar' : 'Ambil Nomor' }}</button>
</div>
@endsection
@push('scripts')
<script>
const f = document.getElementById('orderForm');
const fmt = n => 'Rp' + Number(n).toLocaleString('id-ID');
function summary() {
  const s = f.querySelector('input[name=service_id]:checked');
  document.getElementById('sumName').textContent = s ? s.dataset.name : '–';
  document.getElementById('sumPrice').textContent = s ? fmt(s.dataset.price) : '–';
}
f.addEventListener('change', summary); summary();
f.addEventListener('submit', () => { const b = document.getElementById('submitBtn'); setTimeout(() => b.disabled = true, 0); });
@if ($isBooking)
const slotsEl = document.getElementById('slots');
const oldSlot = @json(old('slot'));
async function loadSlots() {
  const barber = f.querySelector('input[name=barber_id]:checked');
  const svc = f.querySelector('input[name=service_id]:checked');
  const date = f.querySelector('input[name=date]:checked');
  if (!barber || !svc || !date) { slotsEl.innerHTML = '<div class="small muted">Pilih kapster dulu.</div>'; return; }
  document.getElementById('slotBarber').textContent = 'Kapster: ' + barber.closest('label').querySelector('span:last-child').textContent;
  slotsEl.innerHTML = '<div class="small muted">Memuat jam…</div>';
  const q = new URLSearchParams({ barber_id: barber.value, service_id: svc.value, date: date.value });
  const r = await fetch('{{ route('branch.slots', $branch) }}?' + q); const list = await r.json();
  if (!list.length) { slotsEl.innerHTML = '<div class="small muted">Tidak ada jam di tanggal ini.</div>'; return; }
  const avail = list.filter(s => s.available);
  slotsEl.innerHTML = list.map(s => s.available
    ? `<label class="slot"><input type="radio" name="slot" value="${s.time}" required ${s.time === oldSlot ? 'checked' : ''}>${s.time.replace(':', '.')}</label>`
    : `<span class="slot full">${s.time.replace(':', '.')} · Penuh</span>`).join('');
  if (!avail.length) slotsEl.insertAdjacentHTML('beforeend', '<div class="small muted" style="grid-column:1/-1">Jadwal hari ini sudah penuh, coba tanggal lain.</div>');
}
f.addEventListener('change', e => { if (['barber_id', 'service_id', 'date'].includes(e.target.name)) loadSlots(); });
loadSlots();
@endif
</script>
@endpush
