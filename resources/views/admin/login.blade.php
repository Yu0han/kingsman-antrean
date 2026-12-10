@extends('layouts.public')
@section('title', 'Masuk Admin')
@section('content')
<section class="hero" style="padding-bottom:36px">@include('partials.logo', ['variant' => 'light'])<div class="eyebrow">Panel Kasir & Admin</div></section>
<form method="post" class="content">
  @csrf
  @include('partials.flash')
  <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
  <label class="field">Kata sandi<input type="password" name="password" required autocomplete="current-password"></label>
  <label class="row small"><input type="checkbox" name="remember" value="1" checked> Tetap masuk di perangkat ini</label>
  <button class="btn block">Masuk</button>
</form>
@endsection
