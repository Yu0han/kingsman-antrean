@extends('layouts.admin')
@section('title', 'Layanan & Harga')
@section('content')
<div><h1>Layanan & Harga</h1><div class="small muted">Berlaku untuk semua cabang. Durasi dipakai untuk menghitung perkiraan waktu tunggu & slot booking.</div></div>
@include('partials.flash')
@foreach ($services->concat([null]) as $s)
<form method="post" action="{{ route('admin.services.save', $s) }}" class="card stack" style="--g:10px">
  @csrf
  <div class="row between"><b>{{ $s ? $s->name : '+ Layanan baru' }}</b>@if($s)<span class="pill {{ $s->is_active ? 'green' : 'grey' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span>@endif</div>
  <div class="grid3">
    <label class="field">Nama<input type="text" name="name" value="{{ $s?->name }}" required></label>
    <label class="field">Harga (Rp)<input type="number" name="price" value="{{ $s?->price }}" min="0" step="1000" required></label>
    <label class="field">Durasi (menit)<input type="number" name="duration_minutes" value="{{ $s?->duration_minutes ?? 30 }}" min="5" required></label>
  </div>
  <div class="grid3">
    <label class="field" style="grid-column:span 2">Keterangan<input type="text" name="description" value="{{ $s?->description }}"></label>
    <label class="field">Urutan<input type="number" name="sort" value="{{ $s?->sort ?? 0 }}"></label>
  </div>
  <div class="row between wrap">
    <div class="row wrap small"><label class="row" style="--g:6px"><input type="checkbox" name="price_is_from" value="1" @checked($s?->price_is_from)> Harga "mulai dari"</label>
      <label class="row" style="--g:6px"><input type="checkbox" name="is_active" value="1" @checked($s?->is_active ?? true)> Aktif</label></div>
    <button class="btn sm">Simpan</button>
  </div>
</form>
@endforeach
@endsection
