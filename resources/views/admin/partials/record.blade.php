@php
    $name = $entry->name ?? $entry->title ?? $entry->question;
    $state = match ($group) {
        'products' => $entry->status,
        'categories' => null,
        default => $entry->visible ? 'published' : 'hidden',
    };
@endphp
<div class="record-row">
    <a class="record-main" href="{{ route('admin.edit', [$group, $entry]) }}">
        @if($group === 'products' && ($photo = $entry->images->first()))
            <img class="record-photo" src="{{ route('media', ['image', $photo]) }}" loading="lazy" alt="">
        @elseif($group === 'production' && ($entry->path || $entry->video || $entry->video_url))
            <x-activity-thumbnail :activity="$entry" />
        @elseif($group === 'certificates' && $entry->path)
            @if(Str::endsWith(strtolower($entry->path), '.pdf'))
                <span class="record-symbol record-pdf">PDF</span>
            @else
                <img class="record-photo" src="{{ route('media', ['certificate', $entry]) }}" loading="lazy" alt="">
            @endif
        @else
            <span class="record-symbol"><x-admin-icon :name="$group" /></span>
        @endif
        <div>
            <strong>{{ $name }}</strong>
            <div class="record-meta">
                @if($state)
                    <span class="record-status {{ $state }}">{{ $state === 'hidden' ? 'បានលាក់' : __('admin.statuses.'.$state) }}</span>
                @endif
                @if($group === 'production')
                    <span>{{ $entry->video || $entry->video_url ? 'វីដេអូ' : ($entry->path ? 'រូបភាព' : 'អត្ថបទ') }}</span>
                @endif
                @if($group === 'certificates')
                    @if($entry->issuer)<span>{{ $entry->issuer }}</span>@endif
                    @if($entry->issued)<span>ថ្ងៃចេញ {{ $entry->issued }}</span>@endif
                @endif
                @if($entry->featured)<span>ផលិតផលពិសេស</span>@endif
                @if(!$compact)<span>លំដាប់ {{ $entry->sort_order }}</span>@endif
            </div>
        </div>
        @if($compact)<x-admin-icon name="edit" />@endif
    </a>
    @unless($compact)
        <div class="record-actions">
            @if($group === 'products')<a href="{{ route('admin.preview', $entry) }}">មើលជាមុន</a>@endif
            @if($group === 'production')<a href="{{ route('admin.activity-preview', $entry) }}">មើលជាមុន</a>@endif
            @if($group === 'certificates')<a href="{{ route('media', ['certificate', $entry]) }}">មើលជាមុន</a>@endif
            <a class="admin-secondary" href="{{ route('admin.edit', [$group, $entry]) }}"><x-admin-icon name="edit" /> កែសម្រួល</a>
        </div>
    @endunless
</div>
