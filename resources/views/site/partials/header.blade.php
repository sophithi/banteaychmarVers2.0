<header class="mast">
    <div class="wrap bar">
        <a class="identity" href="{{ route('home') }}">
            @if($site->logo)
                <img src="{{ route('media', ['logo', $site]) }}" alt="">
            @endif
            <span>{{ $site->brand }}<small lang="en">BANTEAYCHMAR</small></span>
        </a>

        @if($site->phone)
            <a class="quick-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $site->phone) }}"
               aria-label="ហៅទូរសព្ទទៅ {{ $site->phone }}">
                <x-icon name="contact" />
            </a>
        @endif
        <button type="button" class="menu" aria-controls="links" aria-expanded="false" aria-label="ម៉ឺនុយ">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round">
                <path d="M3 6h18" />
                <path d="M3 12h18" />
                <path d="M3 18h18" />
            </svg>
        </button>

        <nav id="links" aria-label="ម៉ឺនុយ">
            @foreach(config('pages') as $key => $label)
                @php($homeProduction = $key === 'production' && request()->routeIs('home'))
                <a class="nav-{{ $key }}" href="{{ $homeProduction ? '#production' : route($key) }}"
                   @if(request()->routeIs($key) || ($key === 'products' && request()->routeIs('product'))) aria-current="page" @endif>
                    {{ $homeProduction ? 'ការផលិត' : $label }}
                </a>
            @endforeach
        </nav>
    </div>
</header>
