@extends('site.layouts.app')
@section('title', 'សកម្មភាពសិប្បកម្ម')
@section('content')
<section class="activities wrap section" aria-labelledby="activities-title">
    @isset($previewActivity)
        <p class="notice">មើលជាមុនជាឯកជន · {{ $previewActivity->visible ? 'បានផ្សព្វផ្សាយ' : 'បានលាក់' }} ·
            <a href="{{ route('admin.edit', ['production', $previewActivity]) }}">កែសម្រួលសកម្មភាព ↗</a>
        </p>
    @endisset
    <header class="activity-heading">
        <div>
            <span class="kicker" lang="en"><i></i>BANTEAYCHMAR<i></i></span>
            <h1 id="activities-title">សកម្មភាពសិប្បកម្ម</h1>
        </div>
        <div class="activity-tools">
            <input type="search" data-activity-search aria-label="ស្វែងរកសកម្មភាព" placeholder="ស្វែងរកតាមចំណងជើង…" hidden>
            <div class="activity-filters" role="group" aria-label="ប្រភេទមាតិកា" hidden>
                <button type="button" data-filter="all" aria-pressed="true">ទាំងអស់</button>
                <button type="button" data-filter="photo" aria-pressed="false">រូបភាព</button>
                <button type="button" data-filter="video" aria-pressed="false">វីដេអូ</button>
            </div>
        </div>
    </header>

    @if($items->isNotEmpty() || $site->about_photo || $site->video || $site->video_url)
        @include('site.partials.activity-gallery', ['highlights' => false])
    @else
        <p class="empty">មិនទាន់មានរូបភាព ឬវីដេអូសកម្មភាពទេ។</p>
    @endif
    <div class="story-links">
        <a class="button orange" href="{{ route('products') }}">មើលផលិតផល <span aria-hidden="true">→</span></a>
        <a class="editorial-link" href="{{ route('certificates') }}">វិញ្ញាបនបត្រ ↗</a>
    </div>
</section>
@endsection
