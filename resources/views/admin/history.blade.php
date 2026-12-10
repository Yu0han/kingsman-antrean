@extends('layouts.admin')
@section('title', 'Riwayat')
@section('content')
<div class="row between wrap"><div><h1>Riwayat Antrean</h1><div class="small muted">{{ $date->locale('id')->translatedFormat('l, j F Y') }}</div></div>
  <div class="row wrap"><form method="get" class="row"><input type="hidden" name="branch" value="{{ $branch->id }}"><input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" style="width:auto"></form>@include('partials.branch-picker')</div></div>
@include('partials.flash')
<section class="tbl"><table><thead><tr><th>No</th><th>Nama</th><th>Layanan</th><th>Kapster</th><th>Status</th><th>Bayar</th><th>Aksi</th></tr></thead><tbody>
@forelse ($tickets as $t)
  <tr><td><b>{{ $t->label }}</b><br><span class="small muted">{{ $t->isBooking() ? 'jam '.$t->scheduled_at->format('H.i') : $t->created_at->format('H.i') }}</span></td>
    <td>{{ $t->customer_name }}</td><td>{{ $t->service->name }}</td><td>{{ $t->servedBy?->name ?? $t->barber?->name ?? '–' }}</td>
    <td><span class="pill {{ in_array($t->status,['done','serving']) ? 'green' : (in_array($t->status,['waiting','called']) ? 'blue' : 'grey') }}">{{ $t->statusLabel() }}</span></td>
    <td>{{ $t->final_price ? rupiah($t->final_price) : ($t->amount_paid ? rupiah($t->amount_paid).' (online)' : '–') }}</td>
    <td>@if (in_array($t->status, ['skipped']) && $t->queue_date->isToday())
      <form method="post" action="{{ route('admin.ticket.action', [$t, 'requeue']) }}">@csrf<button class="btn sm line">Masukkan lagi</button></form>
    @elseif (in_array($t->status, ['waiting','called']))
      <form method="post" action="{{ route('admin.ticket.action', [$t, 'cancel']) }}" onsubmit="return confirm('Batalkan {{ $t->label }}?')">@csrf<button class="btn sm danger">Batalkan</button></form>
    @endif</td></tr>
@empty
  <tr><td colspan="7" class="muted center" style="padding:28px">Tidak ada data.</td></tr>
@endforelse
</tbody></table></section>
@endsection
