<section class="trade" id="wholesale">
    <div class="wrap trade-grid">
        <div class="trade-intro">
            <span class="overline" lang="en">Wholesale</span>
            @if(request()->routeIs('home'))
                <h2 class="display-title">សម្រាប់ហាង និង<br>អាជីវកម្មម្ហូបអាហារ</h2>
            @else
                <h1 class="display-title">សម្រាប់ហាង និង<br>អាជីវកម្មម្ហូបអាហារ</h1>
            @endif
            <p class="copy">{{ $site->wholesale ? (request()->routeIs('home') ? Str::limit($site->wholesale, 240) : $site->wholesale) : 'ហាងលក់ទំនិញ ភោជនីយដ្ឋាន និងអ្នកចែកចាយ អាចទាក់ទងយើងដើម្បីសាកសួរព័ត៌មានអំពីការទិញបោះដុំ។' }}</p>
        </div>
        @if($displayProducts->isNotEmpty())
            <div class="trade-photo">
                @include('site.partials.carton')
                @include('site.partials.pouches')
            </div>
        @endif
    </div>
    <div class="trade-bar">
        <div class="wrap">
            @if(request()->routeIs('home'))
                <a href="{{ route('wholesale') }}">សាកសួរលក់ដុំ ↗</a>
            @else
                <a href="{{ route('contact') }}">ទំនាក់ទំនងលក់ដុំ ↗</a>
            @endif
            @if($site->phone || $site->telegram)
                <div class="trade-channels">
                    @if($site->telegram)
                        <a href="{{ $site->chat() }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor">
                                <path
                                    d="M21.7 3.5c.9-.4 1.5.1 1.3 1.2l-3.2 15.5c-.2 1.1-1 1.4-1.9.8l-5.3-4-2.7 2.6c-.3.3-.5.4-.9.4l.5-5.5 10-9c.5-.4-.1-.6-.7-.2L6.5 13.1l-5.3-1.7c-1.1-.4-1.1-1.2.2-1.7z" />
                            </svg>
                            Telegram
                        </a>
                    @endif
                    @if($site->phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site->phone) }}">{{ $site->phone }}</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <ul class="wrap trade-topics">
        <li>
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <path d="M4 13 24 3l20 10v22L24 45 4 35zM4 13l20 10 20-10M24 23v22M14 8l20 10v8" />
            </svg>
            ទំហំកញ្ចប់ និងចំនួនក្នុងមួយកេស
        </li>
        <li>
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <path d="M3 14 24 4l21 10-21 10zM3 24l21 10 21-10M3 34l21 10 21-10" />
            </svg>
            ផលិតផលដែលមាន
        </li>
        <li>
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <path d="M7 35H3V9h27v26H15m15-18h8l7 10v8h-5m-8 0h-2M30 27h15" />
                <circle cx="11" cy="36" r="4" />
                <circle cx="36" cy="36" r="4" />
            </svg>
            ជម្រើសដឹកជញ្ជូន
        </li>
    </ul>
</section>
