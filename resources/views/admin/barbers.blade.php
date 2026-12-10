@extends('layouts.admin')
@section('title', 'Kapster')
@section('content')
<div><h1>Kapster</h1><div class="small muted">Nonaktifkan kapster yang libur hari ini agar tidak muncul di pilihan pelanggan.</div></div>
@include('partials.flash')
@foreach ($branches as $br)
<section class="card stack">
  <h2>{{ $br->name }}</h2>
  @foreach ($br->barbers->concat([null]) as $b)
    <form method="post" action="{{ route('admin.barbers.save', $b) }}" class="row wrap" style="border-top:1px solid var(--line);padding-top:12px">
      @csrf<input type="hidden" name="branch_id" value="{{ $br->id }}">
      <input type="text" name="name" value="{{ $b?->name }}" placeholder="{{ $b ? '' : '+ Nama kapster baru' }}" required style="max-width:260px">
      <input type="number" name="sort" value="{{ $b?->sort ?? 0 }}" style="max-width:90px" title="Urutan">
      <label class="row small" style="--g:6px"><input type="checkbox" name="is_active" value="1" @checked($b?->is_active ?? true)> Aktif / masuk hari ini</label>
      <button class="btn sm">{{ $b ? 'Simpan' : 'Tambah' }}</button>
    </form>
  @endforeach
</section>
@endforeach
@endsection
