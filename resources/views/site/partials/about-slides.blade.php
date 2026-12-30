<div class="story-gallery" role="group" aria-label="រូបភាពអំពីយើង">
    <div class="story-slides" id="about-photos" tabindex="0" aria-label="កម្រងរូបភាព" role="group">
        @foreach($slides as [$src, $alt])
            <img class="workshop" src="{{ $src }}" alt="{{ $alt }}" loading="lazy">
        @endforeach
    </div>
    <div class="story-controls" hidden>
        <button type="button" data-shift="-1" aria-controls="about-photos" aria-label="រូបភាពមុន">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5-7 7 7 7"/></svg>
        </button>
        <div class="story-dots" aria-hidden="true">
            @foreach($slides as $slide)
                <span @class(['active' => $loop->first])></span>
            @endforeach
        </div>
        <span class="sr-only" aria-live="polite" aria-atomic="true" data-slide-status></span>
        <button type="button" data-shift="1" aria-controls="about-photos" aria-label="រូបភាពបន្ទាប់">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 5 7 7-7 7"/></svg>
        </button>
    </div>
</div>
