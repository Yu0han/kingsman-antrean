@if ($errors->any())
  <div class="errors">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif
@if (session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
@if (session('info'))<div class="flash info">{{ session('info') }}</div>@endif
