@php($ideas = $displayProducts->filter(fn ($entry) => filled($entry->usage_notes)))
@if($ideas->isNotEmpty() || $activities->isNotEmpty())
<div class="wrap section ideas">
    @if($ideas->isNotEmpty())
        <section>
            <h2>របៀបប្រើប្រាស់ផលិតផល</h2>
            @foreach($ideas as $entry)
                <article class="idea">
                    <a href="{{ route('product',$entry->slug) }}">
                        <img src="{{ route('media',['image',$entry->images->first()]) }}" alt="{{ $entry->name }}" loading="lazy">
                    </a>
                    <div>
                        <a href="{{ route('product',$entry->slug) }}">{{ $entry->name }} ↗</a>
                        <p>{{ Str::limit($entry->usage_notes,180) }}</p>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
    @if($activities->isNotEmpty())
        <section>
            <h2><a href="{{ route('production') }}">សកម្មភាពសិប្បកម្ម ↗</a></h2>
            <div class="activity-previews">
                @foreach($activities as $activity)
                    <a href="{{ route('production') }}#step-{{ $activity->id }}">
                        <x-activity-thumbnail :activity="$activity" />
                        {{ $activity->title }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endif
