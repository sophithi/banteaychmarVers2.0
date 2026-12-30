<section class="wrap section production-highlights" id="production" aria-labelledby="production-title">
    <header class="section-heading">
        <h2 id="production-title">ការផលិត និងសកម្មភាព</h2>
        <a href="{{ route('production') }}" aria-label="មើលសកម្មភាពទាំងអស់">មើលទាំងអស់ <span aria-hidden="true">↗</span></a>
    </header>
    @if($videos && $activities->isNotEmpty())
        <div class="production-pair">
            @include('site.partials.production-video')
            <div class="production-photos" role="group" aria-label="រូបភាពសកម្មភាព">
                @include('site.partials.activity-gallery', ['items' => $activities, 'highlights' => true])
                @if($activities->count() > 1)
                    <div class="photo-navigation" hidden>
                        <button type="button" data-move="-1" aria-label="រូបភាពមុន">‹</button>
                        <span aria-live="polite" aria-atomic="true"></span>
                        <button type="button" data-move="1" aria-label="រូបភាពបន្ទាប់">›</button>
                    </div>
                @endif
            </div>
        </div>
    @elseif($videos)
        @include('site.partials.production-video')
    @elseif($activities->isNotEmpty())
        @include('site.partials.activity-gallery', ['items' => $activities, 'highlights' => true])
    @else
        <p>ស្វែងយល់ពីក្រុមការងារ និងសកម្មភាពប្រចាំថ្ងៃនៅសិប្បកម្មបន្ទាយឆ្មា។</p>
    @endif
</section>
