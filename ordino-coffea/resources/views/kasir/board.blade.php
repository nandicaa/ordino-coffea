@extends('layouts.staff', ['title' => 'Pesanan masuk'])
@section('content')
<div class="head"><div><h1>Pesanan masuk</h1><p class="mute row" style="margin-top:6px"><span class="dot"></span>Pesanan baru muncul otomatis</p></div></div>
<div data-poll="{{ route('kasir.board.partial') }}">@include('kasir.partials.board')</div>
@endsection
