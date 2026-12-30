@extends('site.layouts.app')
@section('title', $product->name)
@section('content')
    <div class="wrap section product-page">
        @if($preview)
            <p class="notice">មើលជាមុនជាឯកជន · {{ __('admin.statuses.' . $product->status) }} · <a
        href="{{ route('admin.edit', ['products', $product]) }}">កែសម្រួលផលិតផល</a></p>@endif
        <a href="{{ route('products') }}">← ផលិតផលទាំងអស់</a>
        <div class="split detail">
            <div class="product-gallery">
                @if($first = $product->images->first())
                    <div class="photo">
                        <a href="{{ route('media', ['image', $first]) }}" target="_blank" rel="noopener"
                            aria-label="មើលរូបភាពពេញ">
                            <img id="main-photo" data-pack="{{ $first->pouchStyle() }}" src="{{ route('media', ['image', $first]) }}"
                                alt="{{ $first->alt ?: $product->name }}">
                        </a>
                    </div>
                @else
                    <div class="photo">@include('site.partials.image-placeholder')</div>
                @endif
                @if($product->images->count() > 1)
                    <div class="actions thumbs">
                        @foreach($product->images as $photo)
                            <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                aria-label="រូបភាពទី {{ $loop->iteration }} · {{ $photo->alt ?: $product->name }}"><img
                                    data-pack="{{ $photo->pouchStyle() }}" src="{{ route('media', ['image', $photo]) }}"
                                    alt="{{ $photo->alt ?: $product->name }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
            <article>
                <span class="kicker">{{ $product->category->name }}</span>
                <h1>{{ $product->name }}</h1>
                <p>{{ $product->summary }}</p>
                <p class="copy">{{ $product->description }}</p>
                @foreach($product->displayPacks() as $pack)
                    <section class="pack" aria-labelledby="pack-{{ $pack->id }}">
                        <h3 id="pack-{{ $pack->id }}">{{ $pack->label }}</h3>
                        @if($pack->hasPackSize() || $pack->units_per_case)
                            <dl>
                                @if($size = $pack->packSize())
                                    <div>
                                        <dt>ក្នុង 1 កញ្ចប់</dt>
                                        <dd>{{ $size }}</dd>
                                    </div>
                                @endif
                                @if($pack->units_per_case)
                                    <div>
                                        <dt>ក្នុង 1 កេស</dt>
                                        <dd>{{ $pack->units_per_case }} កញ្ចប់</dd>
                                    </div>
                                @endif
                                @if($total = $pack->caseTotal())
                                    <div class="pack-total">
                                        <dt>សរុបក្នុង 1 កេស</dt>
                                        <dd>{{ $total }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif
                    </section>
                @endforeach
                @include('site.partials.contact-links')
                @foreach(['usage_notes' => 'របៀបប្រើប្រាស់', 'storage' => 'ការរក្សាទុក', 'ingredients' => 'គ្រឿងផ្សំ'] as $field => $title)
                    @if(filled($product->$field))
                        <h3>{{ $title }}</h3>
                    <p class="copy">{{ $product->$field }}</p>@endif
                @endforeach
            </article>
        </div>
        @if(count($products))
            @include('site.partials.product-cards', ['heading' => 'ផលិតផលពាក់ព័ន្ធ'])
        @endif
    </div>
@endsection
