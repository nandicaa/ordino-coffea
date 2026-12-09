@if (session('flash'))
<div class="flash flash-ok" role="status">
  <div class="flash-body">
    <svg class="ico flash-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
    <div class="flash-text">{{ session('flash') }}</div>
  </div>
  <button type="button" class="flash-close" data-dismiss aria-label="Tutup pemberitahuan">&times;</button>
</div>
@endif
@if ($errors->any())
<div class="flash flash-err" role="alert">
  <div class="flash-body">
    <svg class="ico flash-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div class="flash-text">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
  </div>
  <button type="button" class="flash-close" data-dismiss aria-label="Tutup pemberitahuan">&times;</button>
</div>
@endif
