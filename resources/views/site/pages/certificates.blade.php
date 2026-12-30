@extends('site.layouts.app')
@section('title', config('pages.certificates'))

@section('content')
    @include('site.partials.certificate-gallery')
@endsection
