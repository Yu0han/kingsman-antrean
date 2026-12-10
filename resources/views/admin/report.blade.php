@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
<div class="row between wrap"><div><h1>Laporan</h1><div class="small muted">{{ $from->locale('id')->translatedFormat('j M Y') }} – {{ $to->locale('id')->translatedFormat('j M Y') }}</div></div>
  <form method="get" class="row"><input type="date" name="from" value="{{ $from->toDateString() }}"><input type="date" name="to" value="{{ $to->toDateString() }}"><button class="btn sm">Tampilkan</button></form></div>
<section class="tbl"><table><thead><tr><th>Cabang</th><th>Selesai</th><th>Pendapatan</th><th>DP hangus</th><th>Tidak datang</th><th>Dilewati/batal</th><th>Online</th><th>Walk-in</th><th>Booking</th></tr></thead><tbody>
@foreach ($rows as $r)
  <tr><td><b>{{ $r['branch']->name }}</b></td><td>{{ $r['done'] }}</td><td>{{ rupiah($r['revenue']) }}</td><td>{{ rupiah($r['dp_forfeit']) }}</td><td>{{ $r['no_show'] }}</td><td>{{ $r['skipped'] }}</td><td>{{ $r['online'] }}</td><td>{{ $r['walkin'] }}</td><td>{{ $r['booking'] }}</td></tr>
@endforeach
<tr><td><b>Total</b></td><td><b>{{ $rows->sum('done') }}</b></td><td><b>{{ rupiah($rows->sum('revenue')) }}</b></td><td><b>{{ rupiah($rows->sum('dp_forfeit')) }}</b></td><td>{{ $rows->sum('no_show') }}</td><td>{{ $rows->sum('skipped') }}</td><td>{{ $rows->sum('online') }}</td><td>{{ $rows->sum('walkin') }}</td><td>{{ $rows->sum('booking') }}</td></tr>
</tbody></table></section>
<section class="tbl"><div class="head"><h2>Per kapster</h2></div><table><thead><tr><th>Kapster</th><th>Cabang</th><th>Pelanggan</th><th>Pendapatan</th></tr></thead><tbody>
@forelse ($perBarber as $p)
  <tr><td>{{ $p->servedBy?->name ?? '–' }}</td><td>{{ $p->servedBy?->branch?->name }}</td><td>{{ $p->total }}</td><td>{{ rupiah($p->revenue) }}</td></tr>
@empty
  <tr><td colspan="4" class="muted center" style="padding:20px">Belum ada data.</td></tr>
@endforelse
</tbody></table></section>
@endsection
