<section class="story" id="aboutus">
    <div class="wrap section story-grid">
        <div class="story-intro">
            <span class="overline" lang="en">About Banteaychmar</span>
            @if(request()->routeIs('home'))
                <h2 class="display-title">{{ $site->about_title ?? 'អំពីយើង' }}</h2>
            @else
                <h1 class="display-title">{{ $site->about_title ?? 'អំពីយើង' }}</h1>
            @endif
            @if($site->about_format && (!request()->routeIs('home') || Str::length($site->about) <= 240))
                <div class="about-copy">{{ \App\Support\AboutText::render($site->about_format) }}</div>
            @else
                <p class="copy">{{ $site->about ? (request()->routeIs('home') ? Str::limit($site->about, 240) : $site->about) : 'ស្វែងយល់ពីសិប្បកម្មបន្ទាយឆ្មា និងផលិតផលរបស់យើងដែលផលិតឡើងនៅក្នុងប្រទេសកម្ពុជា' }}</p>
            @endif
        </div>
        <div class="story-media">
            @if($slides = $site->aboutPhotos($displayProducts))
                @if(count($slides) > 1)
                    @include('site.partials.about-slides')
                @else
                    <img class="workshop" src="{{ $slides[0][0] }}" alt="{{ $slides[0][1] }}">
                @endif
            @elseif($displayProducts->isNotEmpty())
                <div class="still-life">
                    @include('site.partials.pouches')
                </div>
            @else
                <div class="story-mark"><span>BANTEAYCHMAR</span></div>
            @endif
        </div>
        <div class="story-links">
            @if(request()->routeIs('home'))
                <a class="editorial-link" href="{{ route('about') }}">អានបន្ថែម <span aria-hidden="true">↗</span></a>
            @else
                <a class="editorial-link" href="{{ route('products') }}">មើលផលិតផល <span aria-hidden="true">↗</span></a>
            @endif
            <a href="{{ request()->routeIs('home') ? '#production' : route('production') }}">{{ config('pages.production') }}</a>
            <a href="{{ route('certificates') }}">វិញ្ញាបនបត្រ</a>
            @if(request()->routeIs('home') && $products->isEmpty())
                <a href="{{ route('products') }}">មើលផលិតផលទាំងអស់ →</a>
            @endif
        </div>
    </div>
    <div class="textile" aria-hidden="true"></div>
</section>
