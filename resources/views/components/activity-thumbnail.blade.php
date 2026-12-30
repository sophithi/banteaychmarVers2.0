@props(['activity'])
<span class="activity-thumbnail">
    @if($activity->path)
        <img src="{{ route('media', ['step', $activity]) }}" alt="" loading="lazy">
    @endif
    @if($activity->video || $activity->video_url)
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 3 21 12 6 21Z"/></svg>
        <span class="sr-only">វីដេអូ</span>
    @endif
</span>
