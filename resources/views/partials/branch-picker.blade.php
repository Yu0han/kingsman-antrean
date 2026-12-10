@if ($branches->count() > 1)
<form method="get" style="margin:0">
  @foreach (request()->except('branch') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
  <select name="branch" onchange="this.form.submit()" style="width:auto;font-weight:600;color:var(--navy)">
    @foreach ($branches as $b)<option value="{{ $b->id }}" @selected($b->id === $branch->id)>{{ $b->name }}</option>@endforeach
  </select>
</form>
@else
<span class="card" style="padding:12px 16px;font-weight:600;color:var(--navy)">{{ $branch->name }}</span>
@endif
