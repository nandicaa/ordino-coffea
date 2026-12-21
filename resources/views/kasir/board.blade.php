@extends('layouts.staff', ['title' => 'Pesanan & pembayaran'])
@section('content')
<div class="head"><div><h1>Pesanan &amp; pembayaran</h1><p class="mute row" style="margin-top:6px"><span class="dot"></span>Status dari barista diperbarui otomatis</p></div></div>
<div data-poll="{{ route('kasir.board.partial') }}">@include('kasir.partials.board')</div>
@endsection
