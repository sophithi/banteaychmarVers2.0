@extends('site.layouts.app')
@section('content')
<section class="hero" aria-labelledby="home-title">
    <div @class(['wrap hero-inner', 'intro-only' => !count($photos)])>
        <div class="intro">
            <div class="kicker"><i></i> ផលិតផលខ្មែរ <i></i></div>
            <h1 id="home-title">@if($site->brand === 'សិប្បកម្មបន្ទាយឆ្មា')សិប្បកម្ម<br><em>បន្ទាយឆ្មា</em>@else{{ $site->brand }}@endif</h1>
            <div class="english" lang="en">BANTEAYCHMAR</div>
            <p>
                @if($displayProducts->contains('slug', 'mayonnaise') && $displayProducts->contains('slug', 'pizza-sauce'))
                    ផលិតផលសិប្បកម្មបន្ទាយឆ្មា <br>ម៉ាយូណេស និងទឹកលាបភីហ្សា សម្រាប់បំពេញគ្រប់តម្រូវការ
                @else
                    ស្វែងយល់ពីផលិតផល និងសិប្បកម្មរបស់យើងនៅកម្ពុជា។
                @endif
            </p>
            <div class="hero-actions">
                <a class="button orange" href="{{ $products->isNotEmpty() ? '#featured-products' : route('products') }}">
                    មើលផលិតផល <span aria-hidden="true">→</span>
                </a>
                <a class="button wholesale-link" href="#wholesale">
                    <svg width="21" height="21" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" fill="none" aria-hidden="true">
                        <path d="M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5"/>
                    </svg>
                    សាកសួរលក់ដុំ
                </a>
            </div>
        </div>
        @if(count($photos))
            <div class="stage">
                <div class="hero-cloth" aria-hidden="true"></div>
                @include('site.partials.hero-illustration')
                @foreach($photos as [$src, $alt, $style, $url])
                    <div class="pouch {{ $style }}">
                        @if($url)
                            <a href="{{ $url }}"><img src="{{ $src }}" alt="{{ $alt }}" fetchpriority="high"></a>
                        @else
                            <img src="{{ $src }}" alt="{{ $alt }}" fetchpriority="high">
                        @endif
                    </div>
                @endforeach
                @if($draftPreview)
                    <a class="draft-preview" href="{{ route('admin.index','products') }}">មើលសេចក្ដីព្រាង · គ្រប់គ្រងផលិតផល →</a>
                @endif
            </div>
        @endif
    </div>
</section>
<div class="weave" aria-hidden="true"></div>
@if($products->isNotEmpty())
<div class="wrap section featured" id="featured-products">
    @include('site.partials.product-cards', ['heading' => 'ផលិតផលពិសេស'])
</div>
@endif
@include('site.partials.production')
@include('site.partials.serving-ideas')
@include('site.partials.about')
@if($certificates->isNotEmpty())
    @include('site.partials.certificate-gallery')
@endif
@include('site.partials.wholesale')
@include('site.partials.faq')
@endsection
