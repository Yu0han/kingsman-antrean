@extends('layouts.admin')
@section('title', 'Log WhatsApp')
@section('content')
<div><h1>Log WhatsApp</h1><div class="small muted">Mode pengiriman: <b>{{ config('kingsman.whatsapp.driver') === 'fonnte' ? 'Fonnte (terkirim sungguhan)' : 'Uji coba (hanya dicatat)' }}</b></div></div>
<section class="tbl"><table><thead><tr><th>Waktu</th><th>Nomor</th><th>Jenis</th><th>Pesan</th><th>Status</th></tr></thead><tbody>
@forelse ($logs as $l)
  <tr><td class="small">{{ $l->created_at->format('d/m H.i') }}</td><td>+{{ $l->phone }}</td><td><span class="pill grey">{{ $l->event }}</span></td>
    <td class="small" style="white-space:pre-line;max-width:420px">{{ \Illuminate\Support\Str::limit($l->message, 220) }}</td>
    <td>{!! $l->success ? '<span class="pill green">OK</span>' : '<span class="pill red" title="'.e($l->response).'">Gagal</span>' !!}</td></tr>
@empty
  <tr><td colspan="5" class="muted center" style="padding:28px">Belum ada pesan.</td></tr>
@endforelse
</tbody></table></section>
{{ $logs->links('partials.pager') }}
@endsection
