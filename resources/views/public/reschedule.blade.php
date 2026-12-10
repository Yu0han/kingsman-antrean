@extends('layouts.public')
@section('title', 'Ganti Jadwal')
@section('content')
<header class="topbar">
  <a class="back" href="{{ route('ticket.show', $t) }}" aria-label="Kembali">‹</a>
  <div class="grow"><h2>Ganti Jadwal</h2><div class="small muted">{{ $t->label }} · hanya bisa 1 kali</div></div>
</header>
<form method="post" class="content" style="padding-top:4px" id="rf">
  @csrf
  @include('partials.flash')
  <div class="card small">Jadwal sekarang: <b>{{ $t->scheduled_at->locale('id')->translatedFormat('l, j F') }} jam {{ $t->scheduled_at->format('H.i') }}</b> bersama {{ $t->barberLabel() }}</div>
  <h3>Tanggal baru</h3>
  <div class="dates {{ count($dates) > 5 ? 'scroll' : '' }}">
    @foreach ($dates as $i => $d)
      <label class="date"><input type="radio" name="date" value="{{ $d->toDateString() }}" @checked($i === 0)><small>{{ $d->locale('id')->isoFormat('ddd') }}</small><b>{{ $d->format('j') }}</b></label>
    @endforeach
  </div>
  <h3>Jam</h3>
  <div class="slots" id="slots"></div>
  <button class="btn block">Simpan Jadwal Baru</button>
</form>
@endsection
@push('scripts')
<script>
const rf = document.getElementById('rf'), slotsEl = document.getElementById('slots');
async function load() {
  const date = rf.querySelector('input[name=date]:checked').value;
  const q = new URLSearchParams({ barber_id: {{ $t->barber_id }}, service_id: {{ $t->service_id }}, date, ignore: '{{ $t->code }}' });
  const list = await (await fetch('{{ route('branch.slots', $t->branch) }}?' + q)).json();
  slotsEl.innerHTML = list.map(s => s.available ? `<label class="slot"><input type="radio" name="slot" value="${s.time}" required>${s.time.replace(':','.')}</label>` : `<span class="slot full">${s.time.replace(':','.')}</span>`).join('') || '<div class="small muted">Tidak ada jam.</div>';
}
rf.addEventListener('change', e => { if (e.target.name === 'date') load(); }); load();
</script>
@endpush
