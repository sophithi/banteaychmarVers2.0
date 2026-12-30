<section class="questions" id="faq">
    <div class="wrap section question-grid" id="fqa">
        <div class="question-title">
            <span class="overline" lang="en">FAQ</span>
            @if(request()->routeIs('home'))
                <h2 class="display-title">សំណួរញឹកញាប់</h2>
            @else
                <h1 class="display-title">សំណួរញឹកញាប់</h1>
            @endif
        </div>
        <div class="question-list">
            @forelse($faqs as $faq)
                <details name="questions" @if($loop->first) open @endif>
                    <summary>{{ $faq->question }}</summary>
                    <div class="answer">
                        <p class="copy">{{ $faq->answer }}</p>
                        @if($faq->page)
                            <a href="{{ route($faq->page) }}">{{ config('pages.'.$faq->page) }} ↗</a>
                        @endif
                    </div>
                </details>
            @empty
                <p>មិនទាន់មានសំណួរនិងចម្លើយទេ។</p>
            @endforelse
        </div>
        <div class="story-links">
            <a class="editorial-link" href="{{ route('contact') }}">ទំនាក់ទំនង <span aria-hidden="true">↗</span></a>
            @if(request()->routeIs('home'))
                <a href="{{ route('faq') }}">សំណួរទាំងអស់ →</a>
            @endif
        </div>
    </div>
</section>
