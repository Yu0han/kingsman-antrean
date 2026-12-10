@extends('layouts.admin')
@section('title', 'Cabang & Aturan')
@section('content')
<div><h1>Cabang & Aturan</h1><div class="small muted">Jam buka, booking, DP dan aturan notifikasi per cabang.</div></div>
@include('partials.flash')
@foreach ($branches->concat([null]) as $b)
<form method="post" action="{{ route('admin.branches.save', $b?->id) }}" class="card stack">
  @csrf
  <div class="row between"><h2>{{ $b?->name ?? '+ Cabang baru' }}</h2>@if($b)<a class="link" target="_blank" href="{{ route('branch.form', $b) }}">Lihat halaman ↗</a>@endif</div>
  <div class="grid3">
    <label class="field">Nama cabang<input type="text" name="name" value="{{ $b?->name }}" required></label>
    <label class="field" style="grid-column:span 2">Alamat<input type="text" name="address" value="{{ $b?->address }}" required></label>
    <label class="field">Link Google Maps<input type="url" name="maps_url" value="{{ $b?->maps_url }}"></label>
    <label class="field">Telepon/WA cabang<input type="text" name="phone" value="{{ $b?->phone }}"></label>
    <label class="field">Urutan<input type="number" name="sort" value="{{ $b?->sort ?? 0 }}"></label>
  </div>
  <div class="grid3">
    <label class="field">Buka Senin–Jumat<span class="row"><input type="time" name="weekday_open" value="{{ substr($b?->weekday_open ?? '10:00',0,5) }}" required><input type="time" name="weekday_close" value="{{ substr($b?->weekday_close ?? '22:00',0,5) }}" required></span></label>
    <label class="field">Buka Sabtu–Minggu<span class="row"><input type="time" name="weekend_open" value="{{ substr($b?->weekend_open ?? '10:00',0,5) }}" required><input type="time" name="weekend_close" value="{{ substr($b?->weekend_close ?? '23:00',0,5) }}" required></span></label>
    <label class="field">Kirim WA saat tinggal … antrean<input type="number" name="notify_when_ahead" value="{{ $b?->notify_when_ahead ?? 2 }}" min="0" required></label>
  </div>
  <hr class="divider">
  <b class="small" style="color:var(--navy)">Booking jam & DP</b>
  <div class="grid3">
    <label class="field">Nominal DP (Rp)<input type="number" name="dp_amount" value="{{ $b?->dp_amount ?? 20000 }}" min="0" step="1000" required></label>
    <label class="field">Jarak antar slot (menit)<input type="number" name="slot_minutes" value="{{ $b?->slot_minutes ?? 45 }}" min="10" required></label>
    <label class="field">Toleransi telat (menit)<input type="number" name="late_tolerance_minutes" value="{{ $b?->late_tolerance_minutes ?? 15 }}" min="0" required></label>
    <label class="field">Batas ganti jadwal (jam sebelum)<input type="number" name="reschedule_min_hours" value="{{ $b?->reschedule_min_hours ?? 2 }}" min="0" required></label>
    <label class="field">Booking bisa sampai (hari ke depan)<input type="number" name="booking_days_ahead" value="{{ $b?->booking_days_ahead ?? 7 }}" min="1" required></label>
  </div>
  <div class="row between wrap">
    <div class="row wrap small">
      <label class="row" style="--g:6px"><input type="checkbox" name="queue_enabled" value="1" @checked($b?->queue_enabled ?? true)> Antrean online aktif</label>
      <label class="row" style="--g:6px"><input type="checkbox" name="booking_enabled" value="1" @checked($b?->booking_enabled)> Booking jam aktif</label>
      <label class="row" style="--g:6px"><input type="checkbox" name="is_active" value="1" @checked($b?->is_active ?? true)> Cabang tampil di website</label>
    </div>
    <button class="btn sm">Simpan</button>
  </div>
</form>
@endforeach
@endsection
