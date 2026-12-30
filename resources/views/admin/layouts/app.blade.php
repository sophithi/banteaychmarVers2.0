<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') · BANTEAYCHMAR · ផ្ទាំងគ្រប់គ្រង</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin">
    <a class="skip" href="#admin-content">រំលងទៅមាតិកា</a>
    @can('admin')
        @php
            $groups = config('admin.groups');
            $activeGroup = collect($groups)->search(fn ($links) => in_array($section ?? '', $links, true));
        @endphp
        <div class="admin-shell">
            <header class="admin-top">
                <div class="admin-context">
                    <button type="button" class="menu" aria-controls="admin-nav" aria-expanded="false" aria-label="ម៉ឺនុយ">
                        <x-admin-icon name="menu" />
                    </button>
                    <a href="{{ route('admin.dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a>
                    @if($activeGroup)
                        <span aria-hidden="true">/</span>
                        <span class="admin-group-name">{{ __('admin.groups.'.$activeGroup) }}</span>
                    @endif
                    <span aria-hidden="true">/</span>
                    <strong>@yield('title')</strong>
                </div>
                <a class="site-link" href="{{ route('home') }}" target="_blank" rel="noopener">មើលគេហទំព័រ <x-admin-icon name="external" /></a>
            </header>
            <nav class="admin-nav" id="admin-nav" aria-label="ផ្ទាំងគ្រប់គ្រង">
                <a class="admin-brand" href="{{ route('admin.dashboard') }}">BANTEAYCHMAR</a>
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <x-admin-icon name="dashboard" /> ទិដ្ឋភាពទូទៅ
                </a>
                @foreach($groups as $key => $links)
                    <div class="admin-nav-group" role="group" aria-label="{{ __('admin.groups.'.$key) }}">
                        @foreach($links as $slug)
                            <a href="{{ route('admin.index', $slug) }}" @if(($section ?? '') === $slug) aria-current="page" @endif>
                                <x-admin-icon :name="$slug" /> {{ $sections[$slug] }}
                            </a>
                        @endforeach
                        @if($key === 'system')
                            <a href="{{ route('admin.users.create') }}" @if(request()->routeIs('admin.users.create')) aria-current="page" @endif>
                                <x-admin-icon name="users" /> បង្កើតអ្នកគ្រប់គ្រង
                            </a>
                        @endif
                    </div>
                @endforeach
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <span>{{ auth()->user()->name }}</span>
                    <button type="submit"><x-admin-icon name="logout" /> ចាកចេញ</button>
                </form>
            </nav>
    @else
        <div class="admin-signin">
            <a class="admin-brand" href="{{ route('home') }}">BANTEAYCHMAR</a>
    @endcan
            <main id="admin-content">
                @if(session('success'))
                    <p class="notice" role="status">{{ session('success') }}</p>
                @endif
                @if($errors->any())
                    <div class="error" role="alert">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
</body>
</html>
