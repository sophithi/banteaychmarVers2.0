@php
    $isVideo = $field === 'video';
    $isCertificate = $section === 'certificates';
    $isPdf = ($stored['format'] ?? '') === 'PDF';
    $role = match ($field) {
        'logo' => 'ស្លាកសញ្ញាគេហទំព័រ',
        'about_photo' => 'រូបថតសម្រាប់ «អំពីយើង»',
        'video' => $section === 'video' ? 'វីដេអូណែនាំសិប្បកម្ម' : 'វីដេអូសកម្មភាព',
        'path' => $isCertificate ? 'វិញ្ញាបនបត្រ' : ($item->video || $item->video_url ? 'រូបគម្របវីដេអូ' : 'រូបថតសកម្មភាព'),
    };
@endphp
<div class="media-field" data-media-field>
    @if($stored)
        <div class="stored-file">
            @if(!$stored['url'])
                <div class="file-preview missing-file"><x-admin-icon :name="$isCertificate ? 'certificates' : ($isVideo ? 'video' : 'production')" /></div>
            @elseif($isVideo)
                <video class="file-preview" controls preload="metadata" playsinline aria-label="{{ $role }}" src="{{ $stored['url'] }}"></video>
            @else
                <a class="file-preview" href="{{ $stored['url'] }}" target="_blank" rel="noopener" aria-label="បើក{{ $role }}">
                    @if($isPdf)
                        <span data-preview-pdf><x-admin-icon name="certificates" /> PDF</span>
                    @else
                        <img src="{{ $stored['url'] }}" alt="{{ $role }}">
                    @endif
                </a>
            @endif
            <div class="file-details">
                <div class="file-role">
                    {{ $role }}
                    @if($stored['url'])<span class="record-status published">បានរក្សាទុក</span>@endif
                </div>
                <strong>{{ $item->title ?? $item->brand }}</strong>
                @if($stored['url'])
                    <div class="file-meta">
                        <b>{{ $stored['format'] }}</b>
                        <span>{{ $stored['size'] }}</span>
                        <span data-file-info></span>
                    </div>
                @else
                    <p class="file-warning" role="alert">រកមិនឃើញឯកសារដែលបានរក្សាទុក។ សូមជ្រើសឯកសារជំនួស។</p>
                @endif
                <div class="file-actions">
                    @if($stored['url'])
                        <a class="admin-secondary" href="{{ $stored['url'] }}" target="_blank" rel="noopener">
                            {{ $isPdf ? 'បើក PDF' : ($isVideo ? 'បើកវីដេអូ' : 'មើលរូបពេញ') }}
                            <x-admin-icon name="external" />
                        </a>
                    @endif
                    @unless($isCertificate)
                        <label class="check">
                            <input type="checkbox" name="remove_{{ $field }}" value="1" data-remove @checked(old('remove_'.$field))>
                            លុបពេលរក្សាទុក
                        </label>
                    @endunless
                </div>
            </div>
        </div>
    @endif
    <label class="file-input">
        <span class="file-select">
            <x-admin-icon name="upload" />
            {{ $stored ? 'ជ្រើសឯកសារជំនួស' : 'ជ្រើសឯកសារ' }}
            <input type="file" name="{{ $field }}" @if($stored) data-replace @endif
                @if($isVideo)
                    data-upload-url="{{ route('admin.video-chunks') }}"
                    data-chunk-bytes="{{ App\Support\VideoUpload::CHUNK_BYTES }}"
                    data-max-mb="{{ App\Support\VideoUpload::MAX_MB }}"
                @endif
                accept="{{ $isVideo ? 'video/mp4,video/webm' : 'image/jpeg,image/png,image/webp'.($isCertificate ? ',application/pdf' : '') }}">
        </span>
        <small>{{ $label }}</small>
    </label>
    <div class="pending-file" hidden>
        <div data-selection-preview></div>
        <div role="status">
            <strong>ឯកសារថ្មី · មិនទាន់រក្សាទុក</strong>
            <span data-selection-name></span>
        </div>
        <button type="button" class="admin-secondary" data-clear-file>បោះបង់</button>
    </div>
</div>
