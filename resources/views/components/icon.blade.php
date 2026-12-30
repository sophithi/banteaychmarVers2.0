@props(['name'])
@php
    $path = match ($name) {
        'users' => 'M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M2 21v-2a7 5 0 0 1 14 0v2M19 7v6m-3-3h6',
        'home' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z',
        'contact' => 'M4 3h4l2 5-3 2q2 5 7 7l2-3 5 2v4q0 2-4 1C10 20 4 14 3 7q-1-4 1-4Z',
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'products' => 'M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
        'categories' => 'M12 3l10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5',
        'production' => 'M5 4h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V6q0-2 2-2zM3 17l5-5 4 4 3-3 6 6M16 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 1 1 3 0',
        'video' => 'M4 5h10q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2zM16 10l6-4v12l-6-4',
        'certificates' => 'M19 9a7 7 0 1 1-14 0 7 7 0 1 1 14 0M8 15l-1 7 5-3 5 3-1-7M9 9l2 2 4-4',
        'about' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 11v5M12 7v.5',
        'wholesale' => 'M3 10l2-7h14l2 7a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0M5 13v8h14v-8M10 21v-5h4v5',
        'faq' => 'M6 3h12q3 0 3 3v9q0 3-3 3H9l-6 4V6q0-3 3-3zM9.5 8a2.5 2.5 0 1 1 3.5 2.3q-1 .5-1 1.2M12 14v.2',
        'settings' => 'M3 6h4m4 0h10M3 12h10m4 0h4M3 18h4m4 0h10M11 6a2 2 0 1 1-4 0 2 2 0 1 1 4 0M17 12a2 2 0 1 1-4 0 2 2 0 1 1 4 0M11 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'logout' => 'M10 3H5q-2 0-2 2v14q0 2 2 2h5M9 12h12m-5-5 5 5-5 5',
        'external' => 'M14 3h7v7M21 3 10 14M10 5H5q-2 0-2 2v12q0 2 2 2h12q2 0 2-2v-5',
        'plus' => 'M12 5v14M5 12h14',
        'refresh' => 'M20 11a8 8 0 0 0-14-4L4 9m0-5v5h5M4 13a8 8 0 0 0 14 4l2-2m0 5v-5h-5',
        'upload' => 'M12 16V3m-5 5 5-5 5 5M4 15v4q0 2 2 2h12q2 0 2-2v-4',
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
        'arrow' => 'M4 12h16m-7-7 7 7-7 7',
        'edit' => 'M4 15 16 3q1-1 2 0l3 3q1 1 0 2L9 20l-6 1zM14 5l5 5',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
    };
@endphp
<svg {{ $attributes }} aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
