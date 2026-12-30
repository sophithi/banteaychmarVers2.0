@extends('site.layouts.app')
@section('title',config("pages.$page"))
@section('content')
<div class="wrap section reading">
    <div class="kicker">BANTEAYCHMAR</div>
    <h1>{{ config("pages.$page") }}</h1>
    @yield('article')
</div>
@endsection
