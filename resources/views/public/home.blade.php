@extends('layouts.public')
@section('title', 'Antrean Online')
@section('content')
<section class="hero">
  @include('partials.logo', ['variant' => 'light'])
  <div class="eyebrow">The Highest Quality</div>
  <h1>Antre dari rumah,<br>datang tepat waktu.</h1>
  <p>Ambil nomor antrean online, lalu kami kabari lewat WhatsApp saat giliranmu sudah dekat.</p>
  <a class="btn gold block" href="#cabang">Ambil Antrean Sekarang</a>
</section>
<main class="content" id="cabang">
  <div class="row between"><h2>Antrean saat ini</h2><span class="small green" style="font-weight:600">● Live</span></div>
  @forelse ($branches as $b)
    @php($s = $summaries[$b->id])
    <a href="{{ route('branch.form', $b) }}" class="card stack" style="--g:10px;text-decoration:none" data-branch="{{ $b->slug }}">
      <div class="row between">
        <h3 style="font-size:17px">{{ $b->name }}</h3>
        <span class="pill {{ $s['open'] ? 'green' : 'grey' }}" data-open>{{ $s['open'] ? 'Buka' : 'Tutup' }}</span>
      </div>
      <div class="small muted">{{ $b->address }}</div>
      <hr class="divider">
      <div class="row" style="--g:16px;font-size:13px;font-weight:500">
        <span><span data-waiting>{{ $s['waiting'] }}</span> orang menunggu</span>
        <span class="gold">± <span data-minutes>{{ $s['minutes'] }}</span> menit</span>
        @if ($b->booking_enabled)<span class="pill gold" style="margin-left:auto">Bisa booking</span>@endif
      </div>
    </a>
  @empty
    <div class="card muted">Belum ada cabang aktif.</div>
  @endforelse
  @if ($branches->isNotEmpty())
    @php($b0 = $branches->first())
    <div class="card stack" style="--g:8px">
      <h3 style="font-size:15px">Buka setiap hari</h3>
      <div class="row between small"><span class="muted">Senin – Jumat</span><b style="font-weight:500">{{ substr($b0->weekday_open,0,5) }} – {{ substr($b0->weekday_close,0,5) }} WITA</b></div>
      <div class="row between small"><span class="muted">Sabtu – Minggu</span><b style="font-weight:500">{{ substr($b0->weekend_open,0,5) }} – {{ substr($b0->weekend_close,0,5) }} WITA</b></div>
    </div>
  @endif
  <a class="small muted center" href="https://instagram.com/{{ config('kingsman.instagram') }}" target="_blank" rel="noopener" style="text-decoration:none">{{ '@'.config('kingsman.instagram') }}</a>
</main>
@endsection
@push('scripts')
<script>
setInterval(async () => {
  try {
    const r = await fetch('{{ route('status') }}'); if (!r.ok) return; const d = await r.json();
    for (const [slug, s] of Object.entries(d)) {
      const el = document.querySelector(`[data-branch="${slug}"]`); if (!el) continue;
      el.querySelector('[data-waiting]').textContent = s.waiting;
      el.querySelector('[data-minutes]').textContent = s.minutes;
      const o = el.querySelector('[data-open]'); o.textContent = s.open ? 'Buka' : 'Tutup'; o.className = 'pill ' + (s.open ? 'green' : 'grey');
    }
  } catch (e) {}
}, 15000);
</script>
@endpush
