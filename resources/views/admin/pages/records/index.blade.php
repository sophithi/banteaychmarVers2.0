@extends('admin.layouts.app')
@section('title', $sections[$section])
@section('content')
    <div class="section-heading">
        <div>
            <h1>{{ $sections[$section] }} <span class="record-count">{{ $items->total() }}</span></h1>
            <p class="section-purpose">{{ __('admin.purposes.'.$section) }}</p>
        </div>
        <a class="button orange" href="{{ route('admin.edit', $section) }}"><x-admin-icon name="plus" /> {{ __('admin.create.'.$section) }}</a>
    </div>
    @if($section === 'production')
        <div class="admin-video-links">
            <a href="{{ route('production') }}" target="_blank" rel="noopener">មើលទំព័រសកម្មភាព <x-admin-icon name="external" /></a>
        </div>
    @endif
    <form class="admin-filters" action="{{ route('admin.index', $section) }}" method="get" role="search">
        <label>
            <x-admin-icon name="search" />
            <input type="search" name="q" value="{{ $search }}" maxlength="200"
                aria-label="ស្វែងរក{{ $sections[$section] }}" placeholder="ស្វែងរក{{ $sections[$section] }}…">
        </label>
        @if($types)
            <select name="type" aria-label="ប្រភេទមាតិកា">
                <option value="">គ្រប់ប្រភេទ</option>
                @foreach($types as $key => $label)<option value="{{ $key }}" @selected($key === $type)>{{ $label }}</option>@endforeach
            </select>
        @endif
        @if($statuses)
            <select name="status" aria-label="ស្ថានភាព">
                <option value="">គ្រប់ស្ថានភាព</option>
                @foreach($statuses as $key => $label)<option value="{{ $key }}" @selected($key === $status)>{{ $label }}</option>@endforeach
            </select>
        @endif
        <button class="button" type="submit">ស្វែងរក</button>
    </form>
    <div class="list-help">
        <span>លេខលំដាប់តូចជាងនឹងបង្ហាញមុន។</span>
        @if($search !== '' || $status || $type)<a href="{{ route('admin.index', $section) }}">សម្អាតតម្រង</a>@endif
    </div>
    <div class="record-list">
        @forelse($items as $entry)
            @include('admin.partials.record', ['group' => $section, 'compact' => false])
        @empty
            <p class="list-empty">{{ $search !== '' || $status || $type ? 'រកមិនឃើញទិន្នន័យដែលត្រូវនឹងការស្វែងរកទេ។' : 'មិនទាន់មានទិន្នន័យទេ។ សូមចុច «'.__('admin.create.'.$section).'» ដើម្បីចាប់ផ្ដើម។' }}</p>
        @endforelse
    </div>
    @include('shared.pagination')
@endsection
