@extends('site.layouts.app')
@section('title', config('pages.contact'))
@section('content')
<div class="wrap contact-page">
    <div class="kicker"><i></i>BANTEAYCHMAR<i></i></div>
    <h1>{{ config('pages.contact') }}</h1>

    @if($site->address || $site->phone || $site->hours)
        <div class="contact-cards">
            @if($site->address)
                <div>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <h2>អាសយដ្ឋាន</h2>
                    @if($site->map_url)
                        <a href="{{ $site->map_url }}" target="_blank" rel="noopener">{{ $site->address }} ↗</a>
                    @else
                        {{ $site->address }}
                    @endif
                </div>
            @endif
            @if($site->phone)
                <div>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h4l2 5-3 2q2 5 7 7l2-3 5 2v4q0 2-4 1C10 20 4 14 3 7q-1-4 1-4Z"/></svg>
                    <h2>លេខទូរស័ព្ទ</h2>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site->phone) }}">{{ $site->phone }}</a>
                </div>
            @endif
            @if($site->hours)
                <div>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 6v6l4 2"/></svg>
                    <h2>ម៉ោងធ្វើការ</h2>
                    {{ $site->hours }}
                </div>
            @endif
        </div>
    @endif

    @if($site->facebook_url || $site->youtube_url || $site->telegram)
        <div class="contact-social">
            @if($site->facebook_url)
                <a href="{{ $site->facebook_url }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#0866ff"/><path fill="white" d="M14 24v-9h3l.5-3.5H14V9c0-1 .4-1.7 1.9-1.7h1.8V4.2L15 4c-3 0-4.7 1.8-4.7 4.8v2.7H7V15h3.3v9Z"/></svg>
                    Facebook ↗
                </a>
            @endif
            @if($site->youtube_url)
                <a href="{{ $site->youtube_url }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect y="4" width="24" height="16" rx="5" fill="#ed0016"/><path fill="white" d="M10 8v8l6-4Z"/></svg>
                    YouTube ↗
                </a>
            @endif
            @if($site->telegram)
                <a href="{{ $site->chat() }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#179edb"/><path fill="white" d="M5 11.5 18 6q1-.4.8 1l-2.1 11q-.2 1-1.3.4L10 14.5l5.6-5.2-7.2 4.3L5 12.5q-1-.5 0-1Z"/></svg>
                    Telegram ↗
                </a>
            @endif
        </div>
    @endif

    @if($site->map_url)
        <div class="contact-map">
            @if($site->map_url === 'https://maps.app.goo.gl/DEg6ZDGFhfTUsuz2A')
                <iframe title="ផែនទីទីតាំង" loading="lazy" src="https://www.google.com/maps?q=11.594167,104.810980&amp;z=15&amp;output=embed" allowfullscreen></iframe>
            @endif
            <a class="button" href="{{ $site->map_url }}" target="_blank" rel="noopener">បើកផែនទី ↗</a>
        </div>
    @endif
    @unless($site->phone || $site->telegram || $site->address || $site->map_url || $site->hours || $site->facebook_url || $site->youtube_url)
        <p class="empty">មិនទាន់មានព័ត៌មានទំនាក់ទំនងទេ។</p>
    @endunless
</div>
@endsection