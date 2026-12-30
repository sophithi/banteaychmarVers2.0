@extends('site.layouts.app')
@section('title','ផលិតផល')
@section('content')
<div class="wrap catalog">
    <form class="search" role="search" action="{{ route('products') }}">
        <h1>ផលិតផលទាំងអស់</h1>
        <div class="catalog-search">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" maxlength="200" placeholder="ស្វែងរកផលិតផល…" aria-label="ស្វែងរកផលិតផល">
            <button class="button" type="submit" name="category" value="{{ $category }}">ស្វែងរក</button>
        </div>
        <div class="category-filters" role="group" aria-label="ប្រភេទផលិតផល">
            <button type="submit" name="category" value="" aria-pressed="{{ $category === '' ? 'true' : 'false' }}">
                <svg aria-hidden="true" viewBox="0 0 16 16" fill="currentColor">
                    <rect width="7" height="7" rx="1.5"/><rect x="9" width="7" height="7" rx="1.5"/>
                    <rect y="9" width="7" height="7" rx="1.5"/><rect x="9" y="9" width="7" height="7" rx="1.5"/>
                </svg>
                គ្រប់ប្រភេទ
            </button>
            @foreach($categories as $cat)
                <button type="submit" name="category" value="{{ $cat->slug }}"
                    aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}">{{ $cat->name }}</button>
            @endforeach
        </div>
        <div class="catalog-count">
            @if($search !== '' || $category !== '')
                <a href="{{ route('products') }}"><span aria-hidden="true">×</span> សម្អាតតម្រង</a>
            @endif
            <span>{{ $products->total() }} ផលិតផល</span>
        </div>
    </form>
    @if(count($products))
        @include('site.partials.catalog-cards')
    @else
        <p class="empty">រកមិនឃើញផលិតផលទេ។ <a href="{{ route('products') }}">មើលទាំងអស់</a></p>
    @endif
    @include('shared.pagination',['items'=>$products])
    <aside class="catalog-trade">
        <svg aria-hidden="true" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
            <path d="M4 13 24 3l20 10v22L24 45 4 35zM4 13l20 10 20-10M24 23v22M14 8l20 10v8"/>
        </svg>
        <strong>ចង់ទិញផលិតផលក្នុងបរិមាណច្រើន?</strong>
        <a href="{{ route('wholesale') }}">សាកសួរលក់ដុំ <span aria-hidden="true">↗</span></a>
    </aside>
</div>
@endsection
