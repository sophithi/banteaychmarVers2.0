<section class="product-selection">
    <div class="section-heading">
        <h2>{{ $heading }}</h2>
        <a href="{{ route('products') }}" aria-label="មើលផលិតផលទាំងអស់">មើលទាំងអស់ <span aria-hidden="true">→</span></a>
    </div>
    @include('site.partials.catalog-cards')
</section>
