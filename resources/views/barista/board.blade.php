@extends('layouts.staff', ['title' => 'Panel barista'])
@section('content')
<div class="head"><div><h1>Panel barista</h1><p class="mute row" style="margin-top:6px"><span class="dot"></span>Pesanan yang sudah dibayar muncul otomatis</p></div></div>
<div data-poll="{{ route('barista.board.partial') }}">@include('barista.partials.board')</div>
@endsection
