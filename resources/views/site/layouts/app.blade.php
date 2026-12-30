<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if($site->logo)
        <link rel="icon" href="{{ route('media', ['logo', $site, 'v' => $site->updated_at?->timestamp]) }}">
    @endif
    <title>@yield('title', $site->brand) · BANTEAYCHMAR</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body id="top" @class(['trade-page' => request()->routeIs('wholesale'), 'home-page' => request()->routeIs('home')])>
<a class="skip" href="#main">រំលងទៅមាតិកា</a>
@include('site.partials.header')
<main id="main">@yield('content')</main>
@include('site.partials.footer')
</body></html>
