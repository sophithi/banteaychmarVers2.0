@foreach($displayProducts as $entry)
    @php($image = $entry->images->first(fn ($photo) => ! $photo->cartonStyle()))
    @continue(! $image)
    <div class="pouch {{ $image->pouchStyle() }}">
        <img src="{{ route('media',['image',$image]) }}" alt="{{ $image->alt ?: $entry->name }}">
    </div>
@endforeach
