<div class="catalog-grid">
    @foreach($products as $entry)
        @php
            $photo = $entry->images->first();
            $style = $photo?->pouchStyle() ?? 'custom';
            $loading = request()->routeIs('products') && $loop->index < 3 ? 'eager' : 'lazy';
        @endphp
        <a class="card catalog-item" href="{{ route('product', $entry->slug) }}">
            <div class="catalog-art art-{{ $style }}">
                @if(!$photo)
                    @include('site.partials.image-placeholder')
                @elseif($style === 'custom')
                    <img class="catalog-original" src="{{ route('media', ['image', $photo]) }}"
                         alt="{{ $photo->alt ?: $entry->name }}" loading="{{ $loading }}">
                @else
                    @include('site.partials.catalog-illustration')
                @endif
            </div>
            <div class="catalog-caption">
                @if(request()->routeIs('products'))
                    <h2>{{ $entry->name }}</h2>
                @else
                    <h3>{{ $entry->name }}</h3>
                @endif
                @if(filled($entry->summary))
                    <p>{{ $entry->summary }}</p>
                @endif
                @if(request()->routeIs('home') && ($pack = $entry->displayPacks()->first()) && ($pack->hasPackSize() || $pack->units_per_case))
                    <div class="featured-pack">
                        @if($size = $pack->packSize())<span>{{ $size }}/កញ្ចប់</span>@endif
                        @if($pack->units_per_case)<span>{{ $pack->units_per_case }} កញ្ចប់/កេស</span>@endif
                    </div>
                @endif
                <span class="catalog-link">មើលលម្អិត <span aria-hidden="true">→</span></span>
            </div>
        </a>
    @endforeach
</div>
