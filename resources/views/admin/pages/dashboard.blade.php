@extends('admin.layouts.app')
@section('title', 'ទិដ្ឋភាពទូទៅ')
@section('content')
    <div class="section-heading">
        <h1>ទិដ្ឋភាពទូទៅ</h1>
        <a class="button orange" href="{{ route('admin.edit', 'products') }}"><x-admin-icon name="plus" /> {{ __('admin.create.products') }}</a>
    </div>

    <div class="dashboard-stats">
        @foreach([
            'published' => ['products', 'ផលិតផលបានផ្សព្វផ្សាយ', 'products'],
            'draft' => ['products', 'ផលិតផលព្រាង', 'edit'],
            'production' => ['production', 'សកម្មភាពសិប្បកម្ម', 'production'],
            'certificates' => ['certificates', 'វិញ្ញាបនបត្រ', 'certificates'],
        ] as $key => [$group, $label, $icon])
            <a class="stat stat-{{ $key }}" href="{{ route('admin.index', ['section' => $group, 'status' => $group === 'products' ? $key : null]) }}">
                <span class="stat-icon"><x-admin-icon :name="$icon" /></span>
                <strong>{{ $counts[$key] }}</strong>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <section class="dashboard-shortcuts">
        <h2>បន្ថែមមាតិកាថ្មី</h2>
        <div>
            @foreach(['categories', 'production', 'certificates', 'faq'] as $slug)
                <a class="admin-secondary" href="{{ route('admin.edit', $slug) }}"><x-admin-icon :name="$slug" /> {{ $sections[$slug] }}</a>
            @endforeach
        </div>
    </section>

    <div class="dashboard-lists">
        @foreach(['products' => $recentProducts, 'production' => $recentActivities] as $group => $entries)
            <section class="record-list">
                <div class="list-heading">
                    <h2>{{ $group === 'products' ? 'ផលិតផលដែលទើបកែប្រែ' : 'សកម្មភាពដែលទើបកែប្រែ' }}</h2>
                    <a href="{{ route('admin.index', $group) }}">មើលទាំងអស់ <x-admin-icon name="arrow" /></a>
                </div>
                @forelse($entries as $entry)
                    @include('admin.partials.record', ['compact' => true])
                @empty
                    <a class="list-empty" href="{{ route('admin.edit', $group) }}"><x-admin-icon name="plus" /> {{ __('admin.create.'.$group) }}</a>
                @endforelse
            </section>
        @endforeach
    </div>
@endsection
