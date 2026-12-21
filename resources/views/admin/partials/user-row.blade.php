@php($bio = array_filter([
  $u->phone ?? $u->wa ?? null,
  $u->gender ?? null,
  ! empty($u->birth_date) ? 'Lahir ' . $u->birth_date->format('d/m/Y') : null,
  ! empty($u->joined_at) ? 'Gabung ' . $u->joined_at->format('d/m/Y') : null,
]))
@php($avatar = $u->photoUrl())
<tr>
  <td data-l="Nama">
    <div class="row" style="gap:11px;flex-wrap:nowrap;align-items:flex-start">
      <span class="av-circle" aria-hidden="true">
        @if ($avatar)
          <img src="{{ $avatar }}" alt="{{ $u->name }}">
        @else
          {{ $u->initials() }}
        @endif
      </span>
      <div style="min-width:0">
        <b>{{ $u->name }}</b>
        @if ($bio)<div class="mute small">{{ implode(' · ', $bio) }}</div>@endif
        @if (! empty($u->address))<div class="mute small">{{ $u->address }}</div>@endif
      </div>
    </div>
  </td>
  <td data-l="Email">{{ $u->email }}</td>
  <td data-l="Shift">@if($u->isCashier())<span class="tag {{ $u->isBarista() ? 'ok' : 'car' }}">{{ $u->positionLabel() }}</span> @endif{{ $u->shift ?? '-' }}</td>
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
        <form method="post" action="{{ route('admin.users.destroy', ['type' => $u->roleKey(), 'id' => $u->id]) }}" class="inline" data-confirm="Hapus permanen akun {{ $u->name }} ({{ $u->roleLabel() }})? Tindakan ini tidak bisa dibatalkan.">@csrf @method('delete')<button class="txt sm danger">Hapus</button></form>
      @endif
    </div>
  </td>
</tr>
