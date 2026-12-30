<footer class="site-footer" id="footer">
    <div class="textile" aria-hidden="true"></div>
    <div class="footer-layout">
        <a class="footer-brand" href="{{ route('home') }}">
            <span>{{ $site->brand }}<small lang="en">Banteaychmar</small></span>
        </a>
        <div class="footer-main">
            <nav class="footer-nav" aria-label="តំណភ្ជាប់">
                @foreach([
                        'ស្វែងយល់' => ['home', 'about', 'production', 'certificates'],
                        'សម្រាប់អតិថិជន' => ['products', 'wholesale', 'faq', 'contact'],
                    ] as $title => $pages)
                    <div>
                        <h2>{{ $title }}</h2>
                        <ul>
                            @foreach($pages as $key)
                                <li>
                                    <a href="{{ route($key) }}" @if(request()->routeIs($key)) aria-current="page" @endif>
                                        {{ config('pages.' . $key) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            @if($site->phone || $site->telegram || $site->hours || $site->address || $site->map_url)
                <section class="footer-contact" aria-labelledby="footer-contact-title">
                    <h2 id="footer-contact-title">ទាក់ទងផ្ទាល់</h2>
                    @if($site->hours)
                        <p>
                            <svg aria-hidden="true" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>ម៉ោងធ្វើការ <bdi>{{ $site->hours }}</bdi></span>
                        </p>
                    @endif
                    @if($site->address || $site->map_url)
                        <p>
                            <svg aria-hidden="true" viewBox="0 0 24 24">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span>
                                {{ $site->address }}
                                @if($site->map_url)
                                    <a href="{{ $site->map_url }}">បើកផែនទី ↗</a>
                                @endif
                            </span>
                        </p>
                    @endif
                    @if($site->phone || $site->telegram)
                        <div class="footer-channels">
                            @if($site->phone)
                                <a class="footer-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $site->phone) }}">
                                    <svg aria-hidden="true" viewBox="0 0 24 24">
                                        <path d="M4 3h4l2 5-3 2q2 5 7 7l2-3 5 2v4q0 2-4 1C10 20 4 14 3 7q-1-4 1-4Z" />
                                    </svg>
                                    <bdi>{{ $site->phone }}</bdi>
                                </a>
                            @endif
                            @if($site->telegram)
                                <a class="footer-chat" href="{{ $site->chat($product->name ?? null) }}">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor" stroke="none">
                                        <path
                                            d="M21.7 3.5c.9-.4 1.5.1 1.3 1.2l-3.2 15.5c-.2 1.1-1 1.4-1.9.8l-5.3-4-2.7 2.6c-.3.3-.5.4-.9.4l.5-5.5 10-9c.5-.4-.1-.6-.7-.2L6.5 13.1l-5.3-1.7c-1.1-.4-1.1-1.2.2-1.7z" />
                                    </svg>
                                    Telegram
                                </a>
                            @endif
                        </div>
                    @endif
                </section>
            @endif
        </div>
        <div class="footer-base">
            <small lang="en">© {{ now()->year }} BANTEAYCHMAR</small>
            <a href="#top">ត្រឡប់ទៅលើ
                <svg aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M12 20V4m-7 7 7-7 7 7" />
                </svg>
            </a>
        </div>
    </div>
</footer>
