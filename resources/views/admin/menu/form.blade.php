@extends('layouts.staff', ['title' => $product->exists ? 'Ubah menu' : 'Menu baru'])
@section('content')
@php($layerRow = fn ($kind, $pct) => '<div class="row" data-layer-row style="flex-wrap:nowrap;gap:6px;margin-bottom:6px"><select aria-label="Jenis lapisan" data-n="kind">' . collect($layerNames)->map(fn ($n, $k) => '<option value="' . $k . '"' . ($k === $kind ? ' selected' : '') . '>' . e($n) . '</option>')->implode('') . '</select><input aria-label="Tinggi lapisan, persen" style="width:80px" inputmode="numeric" data-n="pct" value="' . (int) $pct . '"><button type="button" class="txt sm danger" data-remove="[data-layer-row]">Hapus</button></div>')
@php($optRow = fn ($name, $extra) => '<div class="row" data-opt-row style="flex-wrap:nowrap;gap:6px;margin-top:6px"><input aria-label="Nama pilihan" data-on="name" value="' . e($name) . '" placeholder="Pilihan"><input aria-label="Tambahan harga" style="width:110px" inputmode="numeric" data-on="extra_price" value="' . (int) $extra . '"><button type="button" class="txt sm danger" data-remove="[data-opt-row]" aria-label="Hapus pilihan">×</button></div>')
@php($groupBox = fn ($g) => '<div class="card" data-group style="margin-bottom:10px;padding:12px"><div class="row" style="flex-wrap:nowrap;gap:6px"><input aria-label="Nama grup" data-gn="name" value="' . e($g['name']) . '" placeholder="Misalnya Ukuran"><label class="check" style="flex:none"><input type="checkbox" data-gn="is_active" value="1"' . (! empty($g['is_active']) ? ' checked' : '') . '> Aktif</label><button type="button" class="txt sm danger" data-remove="[data-group]">Hapus</button></div><div data-opts>' . collect($g['options'])->map(fn ($o) => $optRow($o['name'], $o['extra_price']))->implode('') . '</div><button type="button" class="txt sm" data-add="tpl-opt" data-into="[data-opts]" style="margin-top:4px">Tambah pilihan</button></div>')
<div class="head"><div><a href="{{ route('admin.menu.index') }}" class="small">Kembali ke daftar menu</a><h1 style="margin-top:6px">{{ $product->exists ? 'Ubah ' . $product->name : 'Menu baru' }}</h1></div></div>
<form id="menu-form" class="cols2" method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.menu.update', $product) : route('admin.menu.store') }}" data-image="{{ $product->imageUrl() }}">@csrf @if($product->exists) @method('put') @endif
  <div class="grid" style="gap:16px">
    <section class="panel">
      <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $product->name) }}" required></div>
      <div class="row" style="gap:12px"><div class="field" style="flex:1 1 140px"><label for="category">Kategori</label><select id="category" name="category">@foreach (\App\Models\Product::CATEGORIES as $c)<option @selected(old('category', $product->category) === $c)>{{ $c }}</option>@endforeach</select></div>
        <div class="field" style="flex:1 1 140px"><label for="price">Harga</label><input id="price" name="price" inputmode="numeric" value="{{ old('price', $product->price) }}" required></div>
        @unless ($product->exists)<div class="field" style="flex:1 1 140px"><label for="stock">Stok awal</label><input id="stock" name="stock" inputmode="numeric" value="{{ old('stock', 0) }}"></div>@endunless</div>
      <div class="field"><label for="description">Deskripsi</label><input id="description" name="description" maxlength="120" value="{{ old('description', $product->description) }}"></div>
      <label class="check"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $product->is_visible))> Tampilkan di katalog</label>
    </section>
    <fieldset class="panel" data-drink-only style="margin:0"><legend style="font-weight:700;padding:0 6px">Komposisi gelas</legend>
      <p class="hint" style="margin:0 0 10px">Lapisan dari bawah ke atas, dalam persen tinggi gelas. Lapisan gula diatur otomatis dari varian Gula.</p>
      <div class="row" style="gap:12px;margin-bottom:10px"><div style="flex:1 1 140px"><label for="sugar_kind">Jenis gula</label><select id="sugar_kind" name="sugar_kind">@foreach (['syrup' => 'Gula', 'aren' => 'Gula aren', 'caramel' => 'Saus karamel'] as $k => $n)<option value="{{ $k }}" @selected(old('sugar_kind', $product->sugar_kind) === $k)>{{ $n }}</option>@endforeach</select></div>
        <label class="check" style="flex:1 1 140px"><input type="checkbox" name="iced" value="1" @checked(old('iced', $product->iced))> Pakai es batu</label></div>
      <div id="layers">{!! collect($product->layers ?? [])->map(fn ($l) => $layerRow($l[0], $l[1]))->implode('') !!}</div>
      <button type="button" class="ghost sm" data-add="tpl-layer" data-target="#layers">Tambah lapisan</button>
    </fieldset>
    <section class="panel" data-food-only><label for="food_kind">Gambar makanan</label><select id="food_kind" name="food_kind">@foreach (['croissant' => 'Roti / pastry', 'wrap' => 'Wrap / sandwich', 'cake' => 'Kue / brownies', 'cookie' => 'Kukis / biskuit', 'toast' => 'Roti panggang'] as $k => $n)<option value="{{ $k }}" @selected(old('food_kind', $product->food_kind) === $k)>{{ $n }}</option>@endforeach</select><p class="hint">Dipakai kalau menu tidak punya foto.</p></section>
    <fieldset class="panel" style="margin:0"><legend style="font-weight:700;padding:0 6px">Profil rasa &amp; nutrisi (Mood Matcher)</legend>
      <p class="hint" style="margin:0 0 12px">Nilai dasar untuk ukuran Regular gula Normal. Dipakai oleh Coffee Mood Matcher dan kalkulator kafein/kalori real-time.</p>
      <div class="row" style="gap:12px">
        <div class="field" style="flex:1 1 110px"><label for="caffeine_mg">Kafein (mg)</label><input id="caffeine_mg" name="caffeine_mg" type="number" min="0" max="600" value="{{ old('caffeine_mg', $product->caffeine_mg ?? 0) }}"></div>
        <div class="field" style="flex:1 1 110px"><label for="calories_kcal">Kalori (kkal)</label><input id="calories_kcal" name="calories_kcal" type="number" min="0" max="2000" value="{{ old('calories_kcal', $product->calories_kcal ?? 0) }}"></div>
        <div class="field" style="flex:1 1 110px"><label for="sugar_g">Gula (gram)</label><input id="sugar_g" name="sugar_g" type="number" min="0" max="200" value="{{ old('sugar_g', $product->sugar_g ?? 0) }}"></div>
      </div>
      <div class="row" style="gap:12px">
        <div class="field" style="flex:1 1 110px"><label for="bitter_level">Pahit (1–5)</label><select id="bitter_level" name="bitter_level">@for ($lv = 1; $lv <= 5; $lv++)<option value="{{ $lv }}" @selected((int) old('bitter_level', $product->bitter_level ?? 2) === $lv)>{{ $lv }} / 5</option>@endfor</select></div>
        <div class="field" style="flex:1 1 110px"><label for="sweet_level">Manis (1–5)</label><select id="sweet_level" name="sweet_level">@for ($lv = 1; $lv <= 5; $lv++)<option value="{{ $lv }}" @selected((int) old('sweet_level', $product->sweet_level ?? 2) === $lv)>{{ $lv }} / 5</option>@endfor</select></div>
        <div class="field" style="flex:1 1 110px"><label for="creamy_level">Creamy (1–5)</label><select id="creamy_level" name="creamy_level">@for ($lv = 1; $lv <= 5; $lv++)<option value="{{ $lv }}" @selected((int) old('creamy_level', $product->creamy_level ?? 2) === $lv)>{{ $lv }} / 5</option>@endfor</select></div>
      </div>
      @php($wtags = old('weather_tags', $product->weather_tags ?? []))
      <fieldset style="border:0;padding:0;margin:6px 0 0"><legend style="font-weight:600;font-size:14px;margin-bottom:6px">Cocok untuk cuaca</legend>
        <div class="row" style="gap:6px 16px">@foreach (\App\Services\WeatherService::TAGS as $k => $t)<label class="check" style="margin:0"><input type="checkbox" name="weather_tags[]" value="{{ $k }}" @checked(in_array($k, $wtags ?? [], true))> {{ $t }}</label>@endforeach</div>
        <p class="hint">Menu yang ditandai didahulukan di rekomendasi cuaca beranda. Kalau dikosongkan, sistem memilih otomatis dari sajian panas/dingin, rasa, dan nutrisi.</p>
      </fieldset>
    </fieldset>
    <fieldset class="panel" style="margin:0"><legend style="font-weight:700;padding:0 6px">Grup varian</legend>
      <div id="groups">{!! collect($groups)->map($groupBox)->implode('') !!}</div>
      <button type="button" class="ghost sm" data-add="tpl-group" data-target="#groups">Tambah grup varian</button><p class="hint">Contoh: grup Ukuran dengan pilihan Large tambahan 5000.</p>
    </fieldset>
  </div>
  <aside class="panel" style="position:sticky;top:16px">
    <h2 style="margin-bottom:12px">Pratinjau</h2>
    <div id="menu-preview" style="min-height:130px;display:flex;align-items:flex-end;margin-bottom:14px"></div>
    <div class="field"><label for="image">Foto <span class="mute">(opsional, menggantikan gelas)</span></label><input id="image" type="file" name="image" accept="image/*"><p class="hint">JPG atau PNG, di bawah 2 MB.</p>
      @if ($product->image)<label class="check"><input type="checkbox" name="remove_image" value="1"> Hapus foto sekarang</label>@endif</div>
    <button class="btn wide">Simpan menu</button>
  </aside>
</form>
<template id="tpl-layer">{!! $layerRow('milk', 20) !!}</template>
<template id="tpl-opt">{!! $optRow('', 0) !!}</template>
<template id="tpl-group">{!! $groupBox(['name' => '', 'is_active' => true, 'options' => [['name' => '', 'extra_price' => 0]]]) !!}</template>
@endsection
