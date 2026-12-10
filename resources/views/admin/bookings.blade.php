@extends('layouts.admin')
@section('title', 'Booking Jam')
@section('content')
<div class="row between wrap"><div><h1>Booking Jam</h1><div class="small muted">Verifikasi pembayaran & jadwal mendatang</div></div>@include('partials.branch-picker')</div>
@include('partials.flash')
@if (! $branch->booking_enabled)<div class="flash info">Booking jam belum aktif di cabang ini. Pemilik bisa menyalakannya di menu Cabang & Aturan.</div>@endif

@if ($review->isNotEmpty())
<section class="tbl">
  <div class="head"><h2>Menunggu verifikasi pembayaran</h2></div>
  <table><thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Nominal</th><th>Bukti</th><th>Aksi</th></tr></thead><tbody>
  @foreach ($review as $t)
    <tr><td><b>{{ $t->label }}</b></td><td>{{ $t->customer_name }}<br><span class="small muted">+{{ $t->customer_phone }}</span></td>
      <td>{{ $t->scheduled_at->locale('id')->translatedFormat('D, j M H.i') }}<br><span class="small muted">{{ $t->barber?->name }}</span></td>
      <td>{{ rupiah($t->amount_due) }} <span class="pill gold">{{ $t->payment_option === 'dp' ? 'DP' : 'Penuh' }}</span></td>
      <td><a class="link" target="_blank" href="{{ route('admin.ticket.proof', $t) }}">Lihat bukti</a></td>
      <td><div class="actions">
        <form method="post" action="{{ route('admin.ticket.action', [$t, 'paid']) }}">@csrf<button class="btn sm">Terima</button></form>
        <form method="post" action="{{ route('admin.ticket.action', [$t, 'reject']) }}" onsubmit="return confirm('Tolak pembayaran & batalkan booking?')">@csrf<button class="btn sm danger">Tolak</button></form>
      </div></td></tr>
  @endforeach
  </tbody></table>
</section>
@endif

<section class="tbl">
  <div class="head"><h2>Jadwal mendatang</h2></div>
  <table><thead><tr><th>Jadwal</th><th>Kode</th><th>Pelanggan</th><th>Layanan / Kapster</th><th>Pembayaran</th><th>Status</th></tr></thead><tbody>
  @forelse ($upcoming as $t)
    <tr><td><b>{{ $t->scheduled_at->locale('id')->translatedFormat('D, j M') }}</b><br>{{ $t->scheduled_at->format('H.i') }}</td><td>{{ $t->label }}</td>
      <td>{{ $t->customer_name }}<br><span class="small muted">+{{ $t->customer_phone }}</span></td>
      <td>{{ $t->service->name }}<br><span class="small muted">{{ $t->barber?->name }}</span></td>
      <td>{{ rupiah($t->amount_paid) }} / {{ rupiah($t->price) }}<br><span class="small muted">{{ ['none'=>'-','pending'=>'Belum bayar','review'=>'Dicek kasir','paid'=>'Lunas '.($t->payment_option==='dp'?'DP':'penuh'),'expired'=>'Kedaluwarsa','failed'=>'Ditolak'][$t->payment_status] ?? $t->payment_status }}</span></td>
      <td><span class="pill {{ $t->status === 'pending_payment' ? 'gold' : 'blue' }}">{{ $t->statusLabel() }}</span>@if($t->reschedule_count)<br><span class="small muted">sudah ganti jadwal</span>@endif</td></tr>
  @empty
    <tr><td colspan="6" class="muted center" style="padding:28px">Belum ada booking.</td></tr>
  @endforelse
  </tbody></table>
</section>
@endsection
