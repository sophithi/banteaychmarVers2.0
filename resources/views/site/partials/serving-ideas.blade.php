@if($servingProducts->isNotEmpty())
    <section class="serving-ideas" id="serving-ideas" aria-labelledby="serving-title">
        <div class="wrap">
            <h2 id="serving-title">សាកសមសម្រាប់</h2>
            <div class="dish-list">
                @foreach($servingProducts as $entry)
                    @php($dish = config('servings.'.$entry->slug))
                    <a class="dish" href="{{ route('product', $entry->slug) }}">
                        <img class="dish-{{ $entry->slug }}" src="{{ asset('images/servings/'.$dish['image']) }}" alt="" loading="lazy">
                        <div>
                            <h3>{{ $dish['title'] }}</h3>
                            <p>{{ $dish['tip'] }}</p>
                            <span class="dish-product">{{ $entry->name }} <span aria-hidden="true">↗</span></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
