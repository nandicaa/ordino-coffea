@extends('layouts.staff', ['title' => 'Antrean racik'])
@section('content')
<div class="head"><div><h1>Antrean racik</h1><p class="mute row" style="margin-top:6px"><span class="dot"></span>Pesanan lunas diperbarui otomatis</p></div></div>
<div data-poll="{{ route('barista.board.partial') }}">@include('barista.partials.board')</div>
@endsection