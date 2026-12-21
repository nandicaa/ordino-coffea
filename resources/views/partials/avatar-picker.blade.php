@php($currentUrl = $photoUrl ?? null)
@php($fallback = $initials ?? '?')
@php($inputId = $id ?? 'photo')
<div class="field">
  <label for="{{ $inputId }}">{{ $label ?? 'Foto profil' }} <span class="mute">(opsional · JPG/PNG/WebP maks. 10 MB)</span></label>
  <div class="av-upload" data-av-upload>
    <div class="av-preview" data-av-preview>
      @if ($currentUrl)
        <img src="{{ $currentUrl }}" alt="Pratinjau foto profil">
      @else
        <span>{{ $fallback }}</span>
      @endif
    </div>
    <div class="av-upload-ctrl">
      <input id="{{ $inputId }}" name="photo" type="file" accept="image/*" data-av-input>
      @error('photo')
        <p class="small" style="color:var(--err);margin-top:6px">{{ $message }}</p>
      @enderror
      @if ($currentUrl && ! empty($allowRemove))
        <label class="check" style="margin-top:6px;font-size:13px"><input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini</label>
      @endif
    </div>
  </div>
</div>
