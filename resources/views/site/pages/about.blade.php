@extends('site.layouts.app')
@section('title', config('pages.about'))
@section('content')
@include('site.partials.about')
@include('site.partials.serving-ideas')
@include('site.partials.ideas')
@endsection
