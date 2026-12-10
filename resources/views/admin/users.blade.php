@extends('layouts.admin')
@section('title', 'Pengguna')
@section('content')
<div><h1>Pengguna</h1><div class="small muted">Pemilik bisa mengakses semua cabang & pengaturan. Kasir hanya cabangnya sendiri.</div></div>
@include('partials.flash')
@foreach ($users->concat([null]) as $u)
<form method="post" action="{{ route('admin.users.save', $u) }}" class="card stack" style="--g:10px">
  @csrf
  <b>{{ $u?->name ?? '+ Pengguna baru' }}</b>
  <div class="grid3">
    <label class="field">Nama<input type="text" name="name" value="{{ $u?->name }}" required></label>
    <label class="field">Email<input type="email" name="email" value="{{ $u?->email }}" required></label>
    <label class="field">Kata sandi {{ $u ? '(kosongkan jika tetap)' : '' }}<input type="password" name="password" minlength="8" {{ $u ? '' : 'required' }} autocomplete="new-password"></label>
    <label class="field">Peran<select name="role"><option value="kasir" @selected($u?->role === 'kasir')>Kasir</option><option value="owner" @selected($u?->role === 'owner')>Pemilik</option></select></label>
    <label class="field">Cabang (untuk kasir)<select name="branch_id"><option value="">–</option>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected($u?->branch_id === $b->id)>{{ $b->name }}</option>@endforeach</select></label>
  </div>
  <div class="row" style="justify-content:flex-end"><button class="btn sm">Simpan</button></div>
</form>
@if ($u && ! $u->is(auth()->user()))
  <form method="post" action="{{ route('admin.users.delete', $u) }}" onsubmit="return confirm('Hapus {{ $u->name }}?')" style="margin-top:-14px;text-align:right">@csrf @method('DELETE')<button class="link" style="color:var(--red);font-size:12px">Hapus {{ $u->name }}</button></form>
@endif
@endforeach
@endsection
