@if($site->facebook_url || $site->youtube_url)
    <div class="{{ $footer ? 'footer-channels' : 'actions' }}">
        @if($site->facebook_url)
            <a class="{{ $footer ? 'footer-phone' : 'button' }}" href="{{ $site->facebook_url }}" target="_blank" rel="noopener noreferrer">
                Facebook ↗
            </a>
        @endif
        @if($site->youtube_url)
            <a class="{{ $footer ? 'footer-chat' : 'button orange' }}" href="{{ $site->youtube_url }}" target="_blank" rel="noopener noreferrer">
                YouTube ↗
            </a>
        @endif
    </div>
@endif
