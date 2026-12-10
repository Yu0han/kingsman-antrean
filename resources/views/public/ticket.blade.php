@extends('layouts.public')
@section('title', 'Tiket '.$t->label)
@section('app_class', 'ticket-page')
@section('content')
@php($live = in_array($t->status, ['waiting', 'called']) && $t->queue_date->isToday())
<section class="ticket-head">
  <a href="{{ route('home') }}" style="text-decoration:none">@include('partials.logo', ['variant' => 'light'])</a>
  <div style="height:8px"></div>
  <div class="eyebrow">{{ $t->isBooking() ? 'Kode bookingmu' : 'Nomor antreanmu' }}</div>
  <div class="ticket-no">{{ $t->label }}</div>
  <div class="small" style="opacity:.75">{{ $t->branch->name }} · {{ $t->branch->address }}</div>
</section>

<div class="ticket-card" id="card">
  @include('partials.flash')
  <div class="row between">
    <span class="pill {{ match($t->status) { 'called','serving' => 'green', 'waiting' => 'blue', 'pending_payment' => 'gold', 'done' => 'green', default => 'red' } }}" id="stLabel">{{ $t->statusLabel() }}</span>
    @if ($t->isBooking() && $t->payment_status === 'review')<span class="pill gold">Pembayaran sedang dicek</span>@endif
  </div>

  @if ($t->status === 'called')
    <div class="card hl center"><b class="serif" style="font-size:18px">Nomormu dipanggil!</b><br><span class="small">Silakan menuju kursi kapster sekarang.</span></div>
  @endif

  @if ($t->isBooking())
    <div class="big">{{ $t->scheduled_at->locale('id')->translatedFormat('l, j F') }}<br>jam {{ $t->scheduled_at->format('H.i') }} WITA</div>
  @elseif ($live)
    <div class="row between">
      <div><div class="small muted">Sedang dilayani</div><div class="big" id="nowServing">{{ $nowServing }}</div></div>
      <div style="text-align:right"><div class="small muted">Di depanmu</div><div class="big gold"><span id="ahead">{{ $position['ahead'] }}</span> orang</div></div>
    </div>
    <div class="progress"><i id="bar" style="width:{{ $progress }}%"></i></div>
    <div class="kv"><span>Perkiraan dipanggil</span><span style="font-weight:700;color:var(--navy)">± <span id="mins">{{ $position['minutes'] }}</span> menit (sekitar <span id="eta">{{ $eta }}</span>)</span></div>
  @endif

  <div class="kv"><span>Layanan</span><span>{{ $t->service->name }}</span></div>
  <div class="kv"><span>Kapster</span><span>{{ $t->servedBy?->name ?? $t->barberLabel() }}</span></div>
  <div class="kv"><span>Atas nama</span><span>{{ $t->customer_name }}@if($t->customer_phone) · +{{ $t->maskedPhone() }}@endif</span></div>
  @if ($t->isBooking())
    <hr class="divider">
    <div class="kv"><span>Harga layanan</span><span>{{ rupiah($t->price) }}</span></div>
    <div class="kv"><span>Sudah dibayar</span><span>{{ rupiah($t->amount_paid) }}{{ $t->payment_option === 'dp' ? ' (DP)' : '' }}</span></div>
    @if ($t->payment_status === 'paid')
      <div class="kv"><span>Sisa bayar di kasir</span><span style="font-weight:700;color:var(--navy)">{{ rupiah($t->remainingToPay()) }}</span></div>
    @endif
  @endif

  @if ($t->wa_opt_in && $t->customer_phone && in_array($t->status, ['waiting','pending_payment']))
    <div class="row card" style="--g:10px;padding:12px;align-items:flex-start"><span>💬</span><span class="small">
      {{ $t->isBooking() ? 'Konfirmasi & pengingat jadwal dikirim lewat WhatsApp.' : 'Kami kirim WhatsApp saat tinggal '.$t->branch->notify_when_ahead.' antrean lagi. Halaman ini juga update otomatis.' }}</span></div>
  @endif

  @if ($t->status === 'pending_payment' && $t->payment_status === 'pending')
    <a class="btn gold block" href="{{ $t->payment_option === null ? route('payment.show', $t) : ($t->payment_redirect_url ?: route('payment.manual', $t)) }}">Lanjutkan Pembayaran</a>
    <div class="small muted center">Bayar sebelum {{ $t->payment_expires_at?->format('H.i') }} WITA, setelah itu jadwal dilepas.</div>
  @endif
</div>

<div class="content" style="align-items:center;gap:12px">
  <button class="btn light block" type="button" onclick="share()">Bagikan / Simpan Tiket</button>
  @if ($t->canReschedule())
    <a class="btn ghost block" style="color:var(--cream);border-color:var(--cream)" href="{{ route('ticket.reschedule', $t) }}">Ganti Jadwal (1x)</a>
  @endif
  @if (in_array($t->status, ['waiting','called','pending_payment']) && ! ($t->isBooking() && $t->payment_status === 'paid'))
    <form method="post" action="{{ route('ticket.cancel', $t) }}" onsubmit="return confirm('Batalkan {{ $t->isBooking() ? 'booking' : 'antrean' }} ini?')">@csrf
      <button class="link" style="color:#E8A79E">Batalkan {{ $t->isBooking() ? 'booking' : 'antrean' }}</button></form>
  @endif
  @if (in_array($t->status, ['skipped','cancelled','done','no_show','expired']))
    <a class="btn gold block" href="{{ route('branch.form', $t->branch) }}">Ambil Antrean Baru</a>
  @endif
</div>
@endsection
@push('scripts')
<script>
function share() {
  const data = { title: 'Tiket {{ $t->label }}', text: 'Tiket {{ $t->label }} di {{ $t->branch->name }}', url: location.href };
  if (navigator.share) navigator.share(data).catch(() => {}); else { navigator.clipboard?.writeText(location.href); alert('Link tiket disalin. Simpan atau bookmark halaman ini.'); }
}
@if ($live && ! $t->isBooking())
const startStatus = @json($t->status);
setInterval(async () => {
  try {
    const r = await fetch('{{ route('ticket.status', $t) }}'); if (!r.ok) return; const d = await r.json();
    if (d.status !== startStatus) { location.reload(); return; }
    document.getElementById('ahead').textContent = d.ahead;
    document.getElementById('mins').textContent = d.minutes;
    document.getElementById('eta').textContent = d.eta;
    document.getElementById('nowServing').textContent = d.now_serving;
    document.getElementById('bar').style.width = d.progress + '%';
  } catch (e) {}
}, 10000);
@endif
</script>
@endpush
