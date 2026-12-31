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
            </dl>
        @endif
    </section>
@endforeach
