@extends('site.layouts.app')
@section('title', config('pages.faq'))
@section('content')
@include('site.partials.faq', ['faqs' => $items])
@endsection
