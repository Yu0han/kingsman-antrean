@if ($paginator->hasPages())
<nav class="row" style="justify-content:center">
  @if ($paginator->onFirstPage())<span class="btn sm line" style="opacity:.4">‹ Sebelumnya</span>@else<a class="btn sm line" href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>@endif
  <span class="small muted">Hal. {{ $paginator->currentPage() }}</span>
  @if ($paginator->hasMorePages())<a class="btn sm line" href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>@else<span class="btn sm line" style="opacity:.4">Berikutnya ›</span>@endif
</nav>
@endif
