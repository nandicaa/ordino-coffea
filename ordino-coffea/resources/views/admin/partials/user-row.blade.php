@php($bio = array_filter([
  $u->phone ?? $u->wa ?? null,
  $u->gender ?? null,
  ! empty($u->birth_date) ? 'Lahir ' . $u->birth_date->format('d/m/Y') : null,
  ! empty($u->joined_at) ? 'Gabung ' . $u->joined_at->format('d/m/Y') : null,
]))
<tr>
  <td data-l="Nama">
    <b>{{ $u->name }}</b>
    @if ($bio)<div class="mute small">{{ implode(' · ', $bio) }}</div>@endif
    @if (! empty($u->address))<div class="mute small">{{ $u->address }}</div>@endif
  </td>
  <td data-l="Email">{{ $u->email }}</td>
  <td data-l="Shift">{{ $u->shift ?? '-' }}</td>
  <td data-l="Status">@if($u->is_active)<span class="tag ok">Aktif</span>@else<span class="tag mu">Nonaktif</span>@endif @if(! empty($u->must_change_password)) <span class="tag car">Sandi sementara</span>@endif</td>
  <td data-l="Aksi">
    <div class="row" style="flex-wrap:nowrap;gap:4px">
      @if ($u->isStaff())
        <a class="txt sm" href="{{ route('admin.users', ['ubah' => $u->roleKey() . ':' . $u->id]) }}#form-staf">Ubah</a>
      @endif
      @if ($u->roleKey() === auth()->user()->roleKey() && $u->id === auth()->id())
        <span class="mute small">Akun kamu</span>
      @else
        <form method="post" action="{{ route('admin.users.toggle', ['type' => $u->roleKey(), 'id' => $u->id]) }}" class="inline">@csrf<button class="txt sm {{ $u->is_active ? 'danger' : '' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan lagi' }}</button></form>
      @endif
    </div>
  </td>
</tr>
