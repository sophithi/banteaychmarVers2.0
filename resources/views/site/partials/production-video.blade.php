<article class="intro-videos activity-card" aria-labelledby="intro-title">
    @foreach($videos as $src => [$title, $uploaded, $poster])
        @if($loop->first)
            <div class="intro-player">
        @else
            <template>
        @endif
        @if($uploaded)
            <video controls playsinline preload="metadata" aria-label="{{ $title }}" src="{{ $src }}"
                @if($poster) poster="{{ $poster }}" @endif></video>
        @else
            <iframe loading="lazy" title="{{ $title }}" src="{{ $src }}" allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @endif
        @if($loop->first)
            </div>
        @else
            </template>
        @endif
    @endforeach
    <div class="activity-caption">
        <span>វីដេអូ</span>
        <h3 class="activity-title" id="intro-title" aria-live="polite">{{ head($videos)[0] }}</h3>
        @if(count($videos) > 1)
            <div class="intro-navigation" hidden>
                <button type="button" data-move="-1" aria-label="វីដេអូមុន">‹</button>
                <select data-video-picker aria-label="ជ្រើសរើសវីដេអូ"></select>
                <button type="button" data-move="1" aria-label="វីដេអូបន្ទាប់">›</button>
            </div>
        @else
            <p>ស្វែងយល់ពីសកម្មភាពប្រចាំថ្ងៃនៅសិប្បកម្មបន្ទាយឆ្មា។</p>
        @endif
    </div>
</article>
