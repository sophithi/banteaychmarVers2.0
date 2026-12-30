<div class="about-form">
    <div>
        <label>ចំណងជើង
            <input name="about_title" maxlength="255" placeholder="អំពីយើង" value="{{ old('about_title', $item->about_title) }}">
        </label>
        <label for="about-text" id="about-label">ខ្លឹមសារ</label>
        <textarea id="about-text" name="about" rows="10" maxlength="12000">{{ old('about', $item->about) }}</textarea>
        <input type="hidden" name="format" id="about-format" disabled value="{{ is_string($savedFormat = old('format', json_encode($item->about_format))) ? $savedFormat : '' }}">
        <div id="about-editor"></div>
        <h2>{{ $labels['about_photo'] }}</h2>
        @include('admin.partials.media-field', [
            'field' => 'about_photo',
            'stored' => $storedFiles['about_photo'] ?? null,
            'label' => 'JPG, PNG, WebP · 5 MB',
        ])
    </div>
    <aside>
        <h2>រូបភាព</h2>
        <div class="about-thumbs">
            @foreach($item->about_gallery ?? [] as $key => $path)
                <label class="check">
                    <img src="{{ route('media', ['about-'.$key, $item]) }}" alt="">
                    <span><input type="checkbox" name="discard[]" value="{{ $key }}"> លុប</span>
                </label>
            @endforeach
        </div>
        <label class="about-picker">＋ បន្ថែមរូបភាព
            <input type="file" multiple name="photos[]" accept="image/jpeg,image/png,image/webp">
        </label>
        <small>JPG, PNG, WebP · 5 MB ក្នុងមួយរូប · 12 រូប</small>
        <div class="about-thumbs" id="about-preview"></div>
    </aside>
</div>
