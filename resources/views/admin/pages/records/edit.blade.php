@extends('admin.layouts.app')
@section('title', $sections[$section])
@section('content')
@php
    $single = $item instanceof App\Models\SiteSetting;
    $labels = __('admin.fields');
    $headings = __('admin.field_headings')[$section] ?? [];
    if ($section === 'certificates') {
        $labels['path'] = 'វិញ្ញាបនបត្រ (រូបភាព ឬ PDF រហូតដល់ 8 MB)';
    }
    $options = [
        'category_id' => $categories->pluck('name', 'id'),
        'status' => __('admin.statuses'),
        'page' => ['' => 'គ្មាន'] + Arr::only(config('pages'), ['products', 'about', 'production', 'certificates', 'contact', 'wholesale']),
    ];
@endphp
<div class="section-heading">
    <div>
        <h1>{{ ! $single && ! $item->exists ? __('admin.create.'.$section) : 'កែសម្រួល'.$sections[$section] }}</h1>
        @if($section === 'products' && $item->exists)
            <p class="section-purpose">{{ $item->name }}</p>
        @else
            <p class="section-purpose">{{ __('admin.purposes.'.$section) }}</p>
        @endif
    </div>
    @if(!$single)<a href="{{ route('admin.index', $section) }}">ត្រឡប់ទៅបញ្ជី</a>@endif
</div>
@if($section === 'products' && $categories->isEmpty())
    <p class="notice"><a href="{{ route('admin.edit', 'categories') }}">សូមបង្កើតប្រភេទផលិតផលជាមុន →</a></p>
@endif
@if($section === 'products')
    <nav class="product-jumps" aria-label="ផ្នែកកែសម្រួលផលិតផល">
        <a href="#product-name">ព័ត៌មានទូទៅ</a>
        <a href="#product-summary">ព័ត៌មានលម្អិត</a>
        <a href="#product-status">ការផ្សព្វផ្សាយ</a>
        <a href="#product-images">រូបភាព</a>
        <a href="#product-packs">កញ្ចប់ និងកេស</a>
        @if($item->exists)
            <a href="{{ route('admin.preview', $item) }}" target="_blank" rel="noopener">មើលជាមុនជាឯកជន <x-admin-icon name="external" /></a>
        @endif
    </nav>
@endif
@if($section === 'production')
    @if($item->exists)
        <a href="{{ route('admin.activity-preview', $item) }}" target="_blank" rel="noopener">មើលសកម្មភាពដែលបានរក្សាទុកជាមុន ↗</a>
    @endif
@elseif($section === 'video')
    <div class="admin-video-links">
        <a href="{{ route('admin.index', ['production', 'type' => 'video']) }}">គ្រប់គ្រងវីដេអូសកម្មភាព <x-admin-icon name="arrow" /></a>
    </div>
@endif
<form class="panel editor" method="post" enctype="multipart/form-data"
    action="{{ route('admin.save', [$section, $single ? null : $item->id]) }}">
    @csrf
    @if($section === 'about')
        @include('admin.partials.about-editor')
    @else
    @foreach($fields as $field)
    @isset($headings[$field])
        <h2 @if($section === 'products') id="product-{{ $field }}" @endif>{{ $headings[$field] }}</h2>
    @endisset
    @if($section === 'production' && $field === 'path')
        <p class="section-purpose">បើបញ្ចូលទាំងរូបថត និងវីដេអូ រូបថតនឹងក្លាយជារូបគម្របវីដេអូ។</p>
    @endif
    @php
        $value = old($field, $item->$field);
        $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    @endphp
    @if(isset($options[$field]))
        <label>{{ $label }}<select name="{{ $field }}">
                @foreach($options[$field] as $key => $text)
                    <option value="{{ $key }}" @selected((string) $key === (string) $value)>{{ $text }}</option>
                @endforeach
            </select></label>
    @elseif(in_array($field, ['featured', 'visible']))
        <label class="check"><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}"
                value="1" @checked($value)> {{ $label }}</label>
    @elseif(in_array($field, ['path', 'about_photo', 'logo', 'video']))
        @include('admin.partials.media-field', ['stored' => $storedFiles[$field] ?? null])
    @elseif(in_array($field, ['description', 'summary', 'usage_notes', 'storage', 'ingredients', 'about', 'wholesale', 'answer', 'address']))
        <label>{{ $label }}<textarea name="{{ $field }}"
                rows="{{ in_array($field, ['description', 'about', 'wholesale']) ? 6 : 3 }}">{{ $value }}</textarea></label>
    @else
    <label>{{ $label }}
        <input name="{{ $field }}"
            type="{{ match ($field) { 'issued', 'expires' => 'date', 'map_url', 'video_url', 'facebook_url', 'youtube_url' => 'url', 'sort_order' => 'number', default => 'text'} }}"
            value="{{ $value ?? ($field === 'sort_order' ? 0 : '') }}" @required(in_array($field, ['title', 'brand', 'name', 'question']))>
    </label>
    @endif
    @endforeach
    @endif
    @if($section === 'products')
        @include('admin.partials.product-options')
    @endif
    <div class="save">
        @if(in_array('video', $fields))
            <div data-upload-progress hidden>
                <progress value="0" max="100" aria-label="ការបង្ហោះវីដេអូ"></progress>
                <span role="status"></span>
            </div>
            <p class="error" data-upload-error role="alert" hidden></p>
        @endif
        <button class="button orange" type="submit">រក្សាទុកការកែប្រែ</button>
    </div>
</form>
@if($section === 'categories' && $item->exists)
    <form class="panel" method="post" action="{{ route('admin.remove', $item) }}"
        data-confirm="តើអ្នកចង់លុបប្រភេទនេះ ហើយផ្ទេរផលិតផលទៅប្រភេទផ្សេងទៀតដែរឬទេ?">
        @csrf @method('DELETE')
        @if($item->products()->exists())
            <label>ផ្ទេរផលិតផលទាំងអស់ទៅ
                <select name="replacement" required>
                    <option value="">ជ្រើសរើសប្រភេទផ្សេងទៀត</option>
                    @foreach($categories->except($item->id) as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                </select>
            </label>
        @endif
        <button class="danger">លុបប្រភេទផលិតផល</button>
    </form>
@endif
@endsection
