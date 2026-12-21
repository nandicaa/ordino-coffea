@extends('layouts.staff', ['title' => 'Bahan baku'])
@section('content')
<div class="head"><div><h1>Bahan baku dan resep</h1><p class="mute" style="margin-top:6px">Stok bahan dipakai saat pesanan lunas. Takaran resep menjadi dasar estimasi biaya bahan.</p></div></div>
<form class="panel" method="post" action="{{ route('admin.ingredients.store') }}" style="margin-bottom:16px">@csrf
  <h2 style="margin-bottom:12px">Tambah bahan</h2>
  <div class="row" style="gap:12px;align-items:flex-end"><div class="field" style="flex:2 1 180px"><label for="new-name">Nama bahan</label><input id="new-name" name="name" placeholder="Misalnya Susu segar" required></div><div class="field" style="flex:1 1 100px"><label for="new-unit">Satuan</label><input id="new-unit" name="unit" placeholder="ml, g, pcs" required></div><div class="field" style="flex:1 1 140px"><label for="new-cost">Biaya per satuan (Rp)</label><input id="new-cost" name="cost_per_unit" inputmode="numeric" value="0" required></div><div class="field" style="flex:1 1 130px"><label for="new-low">Batas stok menipis</label><input id="new-low" name="low_stock_threshold" inputmode="decimal" value="0" required></div><button class="btn">Tambah bahan</button></div>
</form>
<div class="grid" style="gap:14px">
@forelse ($ingredients as $ingredient)
  <section class="panel">
    <div class="between" style="margin-bottom:12px"><div><h2>{{ $ingredient->name }}</h2><p class="mute small">Stok <b>{{ $ingredient->stock }} {{ $ingredient->unit }}</b> · biaya Rp {{ number_format($ingredient->cost_per_unit, 0, ',', '.') }}/{{ $ingredient->unit }} @if($ingredient->isLow()) · <span style="color:var(--err)">Menipis</span>@endif</p></div></div>
    <div class="cols2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))">
      <div class="grid" style="gap:10px">
        <form method="post" action="{{ route('admin.ingredients.update', $ingredient) }}">@csrf @method('put')
          <div class="row" style="gap:8px;align-items:flex-end"><div class="field" style="flex:2 1 120px"><label>Nama</label><input name="name" value="{{ $ingredient->name }}" required></div><div class="field" style="flex:1 1 80px"><label>Satuan</label><input name="unit" value="{{ $ingredient->unit }}" required></div><div class="field" style="flex:1 1 100px"><label>Rp/satuan</label><input name="cost_per_unit" inputmode="numeric" value="{{ $ingredient->cost_per_unit }}" required></div><div class="field" style="flex:1 1 100px"><label>Batas rendah</label><input name="low_stock_threshold" inputmode="decimal" value="{{ $ingredient->low_stock_threshold }}" required></div><button class="ghost sm">Simpan</button></div>
        </form>
        <form method="post" action="{{ route('admin.ingredients.stock', $ingredient) }}" class="row" style="gap:8px;align-items:flex-end">@csrf<div class="field" style="flex:0 1 140px"><label>Tambah stok ({{ $ingredient->unit }})</label><input name="amount" inputmode="decimal" placeholder="Jumlah" required></div><div class="field" style="flex:1 1 160px"><label>Catatan</label><input name="reason" placeholder="Pembelian stok"></div><button class="btn sm">Catat stok masuk</button></form>
      </div>
      <div>
        <h3 style="margin-bottom:8px">Resep per produk</h3>
        @forelse ($ingredient->products as $product)
          <form method="post" action="{{ route('admin.ingredients.recipe', $ingredient) }}" class="row" style="gap:6px;margin-bottom:6px;align-items:flex-end">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><div class="field" style="flex:1 1 130px"><label>{{ $product->name }} ({{ $ingredient->unit }})</label><input name="amount_per_product" inputmode="decimal" value="{{ $product->pivot->amount_per_product }}" required></div><button class="ghost sm">Simpan</button><button class="txt sm danger" form="remove-recipe-{{ $ingredient->id }}-{{ $product->id }}">Hapus</button></form>
          <form id="remove-recipe-{{ $ingredient->id }}-{{ $product->id }}" method="post" action="{{ route('admin.ingredients.recipe.remove', [$ingredient, $product]) }}" class="inline">@csrf @method('delete')</form>
        @empty<p class="mute small">Belum ada produk yang memakai bahan ini.</p>@endforelse
        <form method="post" action="{{ route('admin.ingredients.recipe', $ingredient) }}" class="row" style="gap:6px;margin-top:8px;align-items:flex-end">@csrf<div class="field" style="flex:1 1 160px"><label>Tambah ke produk</label><select name="product_id" required><option value="">Pilih menu</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></div><div class="field" style="flex:0 1 110px"><label>Takaran ({{ $ingredient->unit }})</label><input name="amount_per_product" inputmode="decimal" required></div><button class="ghost sm">Simpan resep</button></form>
      </div>
    </div>
  </section>
@empty<p class="mute">Belum ada bahan. Tambahkan bahan untuk mulai mencatat resep dan stok.</p>@endforelse
</div>
<h2 style="margin:30px 0 12px">Riwayat stok bahan</h2>
<div class="panel scroll"><table class="stack"><thead><tr><th>Waktu</th><th>Bahan</th><th class="num">Perubahan</th><th>Alasan</th><th>Oleh</th></tr></thead><tbody>
@forelse ($logs as $log)<tr><td data-l="Waktu">{{ $log->created_at->format('j/n H.i') }}</td><td data-l="Bahan">{{ $log->ingredient->name }}</td><td data-l="Perubahan" class="num mono">{{ $log->change }} {{ $log->ingredient->unit }}</td><td data-l="Alasan">{{ $log->reason }}</td><td data-l="Oleh">{{ $log->actor?->name ?? 'Sistem' }}</td></tr>@empty<tr><td colspan="5" class="mute">Belum ada perubahan stok.</td></tr>@endforelse
</tbody></table></div>
@endsection