@if ($needsReview)
  <a class="flash info" href="{{ route('admin.bookings') }}" style="text-decoration:none;display:block">⚠ {{ $needsReview }} pembayaran booking menunggu verifikasi. Cek sekarang →</a>
@endif
<div class="stats">
  <div class="stat"><small>Menunggu</small><b>{{ $stats['waiting'] }} orang</b></div>
  <div class="stat"><small>Sedang dilayani</small><b>{{ $stats['serving'] }} kursi</b></div>
  <div class="stat"><small>Selesai hari ini</small><b>{{ $stats['done'] }} pelanggan</b></div>
  <div class="stat"><small>Rata-rata tunggu</small><b class="gold">{{ $stats['avg_wait'] }} menit</b></div>
  <div class="stat"><small>Pendapatan hari ini</small><b class="green">{{ rupiah($stats['revenue']) }}</b></div>
</div>
<div class="cols">
  <section class="stack" style="--g:12px">
    <h2>Kursi kapster</h2>
    @forelse ($barbers as $b)
      @php($cur = $serving->get($b->id))
      @php($next = $waiting->first(fn ($t) => (! $t->barber_id || $t->barber_id === $b->id) && (! $t->isBooking() || $t->scheduled_at->lte(now()->addMinutes(15)))))
      <div class="card stack" style="--g:10px;{{ $cur ? '' : 'border:1.5px solid var(--gold)' }}">
        <div class="row between"><b>{{ $b->name }}</b>{!! $cur ? '<span class="pill blue">Melayani</span>' : '<span class="pill green">Kosong</span>' !!}</div>
        @if ($cur)
          <div class="row between">
            <div><div class="big" style="font-size:18px">{{ $cur->label }}</div><div class="small muted">{{ $cur->customer_name }} · {{ $cur->service->name }} · mulai {{ $cur->started_at->format('H.i') }}</div></div>
            <button class="btn sm line" onclick="openFinish('{{ route('admin.ticket.action', [$cur, 'finish']) }}','{{ $cur->label }}',{{ $cur->price }},{{ $cur->amount_paid }})">Selesai</button>
          </div>
        @elseif ($next)
          <div class="row between">
            <span class="small muted">Berikutnya: {{ $next->label }} · {{ $next->customer_name }}</span>
            <form method="post" action="{{ route('admin.ticket.action', [$next, 'start']) }}">@csrf<input type="hidden" name="barber_id" value="{{ $b->id }}"><button class="btn sm">Mulai</button></form>
          </div>
        @else
          <span class="small muted">Tidak ada antrean.</span>
        @endif
      </div>
    @empty
      <div class="card small muted">Belum ada kapster aktif. Tambahkan di menu Kapster.</div>
    @endforelse
  </section>
  <section class="tbl">
    <div class="head"><h2>Daftar tunggu</h2><span class="small muted">WA otomatis saat tinggal {{ $branch->notify_when_ahead }} antrean</span></div>
    <table>
      <thead><tr><th>No</th><th>Nama</th><th>Layanan</th><th>Kapster</th><th>Sumber</th><th>Waktu</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($waiting as $t)
        <tr>
          <td><b class="serif" style="color:var(--navy)">{{ $t->label }}</b>@if($t->status==='called')<br><span class="pill green" style="font-size:10px">Dipanggil</span>@endif</td>
          <td>{{ $t->customer_name }}</td>
          <td>{{ $t->service->name }}</td>
          <td>{{ $t->barber?->name ?? 'Siapa saja' }}</td>
          <td>{!! match($t->type) { 'online' => '<span class="pill gold">Online</span>', 'walkin' => '<span class="pill blue">Walk-in</span>', default => '<span class="pill green">Booking '.($t->payment_option === 'full' ? 'Lunas' : 'DP').'</span>' } !!}</td>
          <td>{{ $t->isBooking() ? 'jam '.$t->scheduled_at->format('H.i') : $t->created_at->diffForHumans(null, true).' lalu' }}</td>
          <td><div class="actions">
            <form method="post" action="{{ route('admin.ticket.action', [$t, 'call']) }}">@csrf<button class="btn sm">Panggil</button></form>
            @if ($t->isBooking())
              <form method="post" action="{{ route('admin.ticket.action', [$t, 'noshow']) }}" onsubmit="return confirm('Tandai {{ $t->label }} tidak datang? DP tidak dikembalikan.')">@csrf<button class="btn sm danger">Tidak datang</button></form>
            @else
              <form method="post" action="{{ route('admin.ticket.action', [$t, 'skip']) }}">@csrf<button class="btn sm line">Lewati</button></form>
            @endif
          </div></td>
        </tr>
      @empty
        <tr><td colspan="7" class="muted center" style="padding:28px">Belum ada antrean.</td></tr>
      @endforelse
      </tbody>
    </table>
  </section>
</div>
