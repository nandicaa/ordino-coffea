@if (session('flash'))<div class="demo flash" role="status">{{ session('flash') }}</div>@endif
@if ($errors->any())<div class="demo flash" role="alert" style="border-color:var(--err)">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
