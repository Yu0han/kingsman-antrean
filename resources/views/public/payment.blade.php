@extends('layouts.public')
@section('title', 'Pembayaran')
@section('content')
<header class="topbar">
  <a class="back" href="{{ route('ticket.show', $t) }}" aria-label="Kembali">‹</a>
  <div class="grow"><h2>Pembayaran</h2><div class="small muted">Booking {{ $t->label }}</div></div>
</header>
<form method="post" action="{{ route('payment.start', $t) }}" class="content" style="padding-top:4px">
  @csrf
  @include('partials.flash')
  <div class="card dark stack" style="--g:6px">
    <h3>{{ $t->branch->name }}</h3>
    <div class="small" style="opacity:.8">{{ $t->scheduled_at->locale('id')->translatedFormat('l, j F Y') }} · {{ $t->scheduled_at->format('H.i') }} WITA<br>{{ $t->service->name }} · Kapster {{ $t->barberLabel() }}</div>
  </div>
  <h3>Pilih cara bayar</h3>
  @php($dp = min($t->branch->dp_amount, $t->price))
  <label class="opt" style="align-items:flex-start">
    <input type="radio" name="option" value="dp" checked><span class="radio" style="margin-top:2px"></span>
    <span class="grow stack" style="--g:4px"><span class="row between"><b>Bayar DP</b><span class="price">{{ rupiah($dp) }}</span></span>
      <span class="small muted">Sisa {{ rupiah($t->price - $dp) }} dibayar di kasir. DP hangus jika tidak datang lebih dari {{ $t->branch->late_tolerance_minutes }} menit dari jadwal.</span></span>
  </label>
  <label class="opt" style="align-items:flex-start">
    <input type="radio" name="option" value="full"><span class="radio" style="margin-top:2px"></span>
    <span class="grow stack" style="--g:4px"><span class="row between"><span class="row" style="--g:8px"><b>Bayar penuh</b><span class="pill green" style="font-size:10px">Bisa ganti hari</span></span><span class="price">{{ rupiah($t->price) }}</span></span>
      <span class="small muted">Berhalangan? Bisa ganti jadwal 1 kali, paling lambat {{ $t->branch->reschedule_min_hours }} jam sebelum jadwal.</span></span>
  </label>
  <div class="card row between">
    <div><b style="color:var(--navy)">{{ $driver === 'midtrans' ? 'QRIS / E-wallet / VA' : 'Transfer / QRIS' }}</b><div class="small muted">{{ $driver === 'midtrans' ? 'GoPay, OVO, DANA, ShopeePay, m-banking' : 'Upload bukti, dicek kasir' }}</div></div>
  </div>
  <div class="card stack" style="--g:6px">
    <b class="small" style="color:var(--navy)">Ketentuan booking</b>
    <div class="small muted" style="line-height:1.6">• Toleransi keterlambatan {{ $t->branch->late_tolerance_minutes }} menit.<br>• DP dipotong dari total saat bayar di kasir.<br>• DP tidak bisa dikembalikan jika tidak datang.<br>• Pembayaran penuh bisa ganti jadwal 1 kali.<br>• Selesaikan pembayaran sebelum {{ $t->payment_expires_at?->format('H.i') }} WITA.</div>
  </div>
  <button class="btn gold block">Lanjut Bayar</button>
</form>
@endsection
