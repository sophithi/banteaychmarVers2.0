@props(['title', 'description' => null, 'photo' => null, 'video' => null, 'videoUrl' => null, 'eager' => false, 'highlight' => false])
@php
    $embed = App\Models\SiteSetting::embed($videoUrl);
    $type = $video || $embed ? 'video' : ($photo ? 'photo' : 'text');
    $label = ['video' => 'វីដេអូ', 'photo' => 'រូបភាព', 'text' => 'អត្ថបទ'][$type];
@endphp
<article {{ $attributes->class('activity-card') }} data-media="{{ $type }}">
    @if($type !== 'text')
        <a class="activity-preview" href="{{ $video ?: ($embed ? $videoUrl : $photo) }}" target="_blank" rel="noopener"
            aria-label="{{ $type === 'video' ? 'មើលវីដេអូ' : 'មើលរូបភាពពេញ' }} · {{ $title }}">
            @if($photo)
                @if($highlight)
                    <img class="activity-backdrop" src="{{ $photo }}" loading="{{ $eager ? 'eager' : 'lazy' }}" alt="">
                @endif
                <img class="activity-photo" src="{{ $photo }}" loading="{{ $eager ? 'eager' : 'lazy' }}" alt="{{ $title }}">
            @elseif($video)
                <video src="{{ $video }}" preload="none" muted playsinline aria-hidden="true" tabindex="-1"></video>
                <span class="activity-duration" hidden></span>
            @else
                <span lang="en">{{ str_contains($embed, 'vimeo.com') ? 'Vimeo' : 'YouTube' }}</span>
            @endif
            <span class="activity-icon" aria-hidden="true">
                @if($type === 'video')
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M6 3 21 12 6 21Z" />
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 9V4h5m6 0h5v5m0 6v5h-5m-6 0H4v-5" />
                    </svg>
                @endif
            </span>
        </a>
        <template>
            @if($video)
                <video controls autoplay playsinline src="{{ $video }}" aria-label="{{ $title }}"
                    @if($photo) poster="{{ $photo }}" @endif></video>
            @elseif($embed)
                <iframe title="{{ $title }}" src="{{ $embed }}" allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"></iframe>
            @else
                <img src="{{ $photo }}" alt="{{ $title }}">
            @endif
        </template>
    @endif
    <div class="activity-caption">
        <span class="activity-label">{{ $label }}</span>
        @if($highlight)
            <h3 class="activity-title">{{ $title }}</h3>
        @else
            <h2 class="activity-title">{{ $title }}</h2>
        @endif
        @if(filled($description))
        <p class="copy">{{ $description }}</p>@endif
    </div>
</article>
