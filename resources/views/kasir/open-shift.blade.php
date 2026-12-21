@extends('layouts.staff', ['title' => 'Buka shift'])
@section('content')
<div class="head"><h1>Buka shift</h1></div>
<form class="panel" method="post" action="{{ route('kasir.shift.open') }}" style="max-width:460px">@csrf
  <p class="mute" style="margin-bottom:16px">Semua transaksi tercatat atas nama {{ auth()->user()->name }} dan shift ini.</p>
  <div class="field"><label for="cash">Modal awal kas</label><input id="cash" name="cash" inputmode="numeric" pattern="[0-9]*" placeholder="Misalnya 300000" value="{{ old('cash') }}" required></div>
  <button class="btn wide">Buka shift</button>
</form>
@endsection
