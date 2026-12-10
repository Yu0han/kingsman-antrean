@extends('layouts.public')
@section('title', 'Transfer')
@section('content')
<header class="topbar">
  <a class="back" href="{{ route('ticket.show', $t) }}" aria-label="Kembali">‹</a>
  <div class="grow"><h2>Selesaikan Pembayaran</h2><div class="small muted">Booking {{ $t->label }}</div></div>
</header>
<form method="post" action="{{ route('payment.proof', $t) }}" enctype="multipart/form-data" class="content" style="padding-top:4px">
  @csrf
  @include('partials.flash')
  <div class="card dark center stack" style="--g:6px">
    <div class="eyebrow">Total yang harus dibayar</div>
    <div class="serif" style="font-size:32px;font-weight:700;color:var(--cream)">{{ rupiah($t->amount_due) }}</div>
    <div class="small" style="opacity:.8">sebelum {{ $t->payment_expires_at?->format('H.i') }} WITA</div>
  </div>
  @if ($bank['qris_image'])
    <div class="card center"><img src="{{ asset($bank['qris_image']) }}" alt="QRIS" style="max-width:240px;width:100%"><div class="small muted">Scan QRIS dengan e-wallet atau m-banking</div></div>
  @endif
  <div class="card stack" style="--g:6px">
    <div class="small muted">Transfer ke rekening</div>
    <div class="row between"><b class="serif" style="font-size:18px">{{ $bank['bank_name'] }} {{ $bank['account_number'] }}</b>
      <button type="button" class="link" onclick="navigator.clipboard?.writeText('{{ $bank['account_number'] }}');this.textContent='Disalin'">Salin</button></div>
    <div class="small">a.n. {{ $bank['account_holder'] }}</div>
  </div>
  <label class="field">Upload bukti transfer (foto/screenshot)
    <input type="file" name="proof" accept="image/*" required style="padding:12px;background:#fff;border:1px dashed var(--gold);border-radius:10px">
  </label>
  <button class="btn gold block">Kirim Bukti Pembayaran</button>
  <div class="small muted center">Kasir akan memverifikasi, lalu konfirmasi dikirim lewat WhatsApp.</div>
</form>
@endsection
