<div class="activity-grid">
    @if(!$highlights && !isset($previewActivity) && ($site->video || $site->video_url))
        <x-activity-card id="intro-video" title="វីដេអូណែនាំសិប្បកម្ម"
            :video="$site->video ? route('media', ['video', $site]) : null" :video-url="$site->video_url" />
    @endif
    @foreach($items as $activity)
        <x-activity-card id="step-{{ $activity->id }}" :title="$activity->title"
            :description="$highlights ? Str::limit($activity->description ?? '', 120) : $activity->description"
            :highlight="$highlights" :eager="!$highlights && $loop->index < 3"
            :photo="$activity->path ? route('media', ['step', $activity]) : null"
            :video="$activity->video ? route('media', ['activity-video', $activity]) : null"
            :video-url="$activity->video_url" />
    @endforeach
    @if(!$highlights && !isset($previewActivity) && $site->about_photo)
        <x-activity-card id="workshop-photo" :title="$site->brand" :eager="$items->count() < 3"
            :description="Str::limit($site->about ?? '', 140)" :photo="route('media', ['about_photo', $site])" />
    @endif
</div>
@unless($highlights)
    <p class="empty" data-no-activities role="status" hidden>រកមិនឃើញសកម្មភាពទេ។ សូមប្ដូរពាក្យស្វែងរក ឬប្រភេទមាតិកា។</p>
@endunless

<dialog class="activity-viewer" aria-labelledby="viewer-title">
    <div class="viewer-frame">
        <div class="viewer-bar">
            <h2 id="viewer-title" aria-live="polite"></h2>
            <span data-position></span>
            <button type="button" data-fullscreen aria-label="ពេញអេក្រង់" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5m6 0h5v5m0 6v5h-5m-6 0H4v-5"/></svg>
            </button>
            <button type="button" data-close aria-label="បិទ" autofocus>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14m0-14L5 19"/></svg>
            </button>
        </div>
        <div class="viewer-media"></div>
        <div class="viewer-navigation" role="group" aria-label="រូបភាព និងវីដេអូ">
            <button type="button" data-move="-1" aria-label="មុន">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
            </button>
            <div class="viewer-thumbs"></div>
            <button type="button" data-move="1" aria-label="បន្ទាប់">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </button>
        </div>
    </div>
</dialog>
