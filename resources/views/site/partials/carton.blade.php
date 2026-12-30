@php
    $cartons = $displayProducts->flatMap->images
        ->filter(fn ($photo) => $photo->cartonStyle() && Storage::disk('local')->exists($photo->path))
        ->unique(fn ($photo) => $photo->cartonStyle());
@endphp
@if($cartons->isNotEmpty())
    <figure class="trade-cartons">
        @foreach($cartons as $carton)
            <div class="carton carton-{{ $carton->cartonStyle() }}">
                <img src="{{ route('media', ['image', $carton]) }}" alt="{{ $carton->alt ?: 'កេសផលិតផល' }}"
                    loading="{{ request()->routeIs('home') ? 'lazy' : 'eager' }}">
            </div>
        @endforeach
    </figure>
@endif
