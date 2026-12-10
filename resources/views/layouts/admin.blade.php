<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('title', 'Admin') · {{ config('kingsman.brand') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body>
<div class="admin">
  <aside class="sidebar" id="sb">
    <div class="row between">
      <a href="{{ route('admin.dashboard') }}" style="text-decoration:none">@include('partials.logo', ['variant' => 'light', 'size' => 'sm'])</a>
      <button class="btn sm line menu-toggle" onclick="document.getElementById('sb').classList.toggle('open')">Menu</button>
    </div>
    @php($u = auth()->user())
    <nav>
      <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">Antrean</a>
      <a href="{{ route('admin.bookings') }}" class="{{ request()->routeIs('admin.bookings') ? 'on' : '' }}">Booking Jam</a>
      <a href="{{ route('admin.history') }}" class="{{ request()->routeIs('admin.history') ? 'on' : '' }}">Riwayat</a>
      @if ($u->isOwner())
        <a href="{{ route('admin.services') }}" class="{{ request()->routeIs('admin.services') ? 'on' : '' }}">Layanan & Harga</a>
        <a href="{{ route('admin.barbers') }}" class="{{ request()->routeIs('admin.barbers') ? 'on' : '' }}">Kapster</a>
        <a href="{{ route('admin.branches') }}" class="{{ request()->routeIs('admin.branches') ? 'on' : '' }}">Cabang & Aturan</a>
        <a href="{{ route('admin.report') }}" class="{{ request()->routeIs('admin.report') ? 'on' : '' }}">Laporan</a>
        <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'on' : '' }}">Pengguna</a>
        <a href="{{ route('admin.walog') }}" class="{{ request()->routeIs('admin.walog') ? 'on' : '' }}">Log WhatsApp</a>
      @endif
    </nav>
    <div class="me">
      <b>{{ $u->name }}</b> · {{ $u->isOwner() ? 'Pemilik' : 'Kasir' }}
      <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="link" style="font-size:12px">Keluar</button></form>
    </div>
  </aside>
  <main class="main">
    @yield('content')
  </main>
</div>
@stack('scripts')
</body>
</html>
