@php($compact = request()->routeIs('home'))
<section id="certificates" class="certificates {{ $compact ? 'cert-strip' : 'cert-page' }}"
    aria-labelledby="cert-heading">
    <div class="wrap section cert-content">
        <div class="cert-intro">
            @if($compact)
                <h2 id="cert-heading">វិញ្ញាបនបត្រ</h2>
                <a class="editorial-link" href="{{ route('certificates') }}">មើលទាំងអស់ ↗</a>
            @else
                <h1 id="cert-heading">វិញ្ញាបនបត្រ</h1>
            @endif
        </div>
        @if($certificates->isNotEmpty())
        <div class="cert-list">
            @foreach($certificates as $cert)
            @php($pdf = Str::endsWith(strtolower($cert->path), '.pdf'))
                    <article class="cert-item">
                        <a class="cert-link" href="{{ route('media', ['certificate', $cert]) }}" target="_blank" rel="noopener">
                            <span class="cert-preview">
                                <span class="cert-frame">
                                    @if($pdf)
                                        <span class="cert-fallback" data-preview-pdf>
                                            <svg viewBox="0 0 40 48" width="40" fill="none" stroke="currentColor" stroke-width="2"
                                                aria-hidden="true">
                                                <path d="M4 2h21l11 11v33H4zM25 2v12h11M11 21h18M11 28h18M11 35h10" />
                                            </svg>
                                            PDF
                                        </span>
                                    @else
                                        @php($size = @getimagesize(Storage::disk('local')->path($cert->path)))
                                        <img @if($size) width="{{ $size[0] }}" height="{{ $size[1] }}" loading="lazy" @endif
                                             src="{{ route('media', ['certificate', $cert]) }}" alt="{{ $cert->title }}">
                                    @endif
                                </span>
                            </span>
                            <strong>{{ $cert->title }}</strong>
                            @unless($compact)
                                <span class="cert-open">{{ $pdf ? 'បើកឯកសារ PDF' : 'មើលរូបភាពពេញ' }} ↗</span>
                            @endunless
                        </a>
                        @unless($compact)
                            @if($pdf)
                                <div class="cert-pager" hidden role="group" aria-label="ទំព័រឯកសារ {{ $cert->title }}">
                                    <button type="button" data-step="-1" aria-label="ទំព័រមុន" disabled>←</button>
                                    <span aria-live="polite" aria-atomic="true">ទំព័រ <b data-current>1</b> / <span
                                            data-total></span></span>
                                    <button type="button" data-step="1" aria-label="ទំព័របន្ទាប់">→</button>
                                </div>
                                <p class="cert-error" hidden role="alert">មិនអាចបង្ហាញទំព័រនេះបានទេ។ សូមបើកឯកសារ PDF ខាងលើ។</p>
                            @endif
                            @foreach(['issuer' => 'ចេញដោយ', 'issued' => 'ថ្ងៃចេញ', 'expires' => 'ថ្ងៃផុតកំណត់'] as $field => $label)
                                @if($cert->$field)
                                <p>{{ $label }} · {{ $cert->$field }}</p>@endif
                            @endforeach
                        @endunless
                    </article>
                    @endforeach
                </div>
            @else
        <p class="empty">មិនទាន់មានវិញ្ញាបនបត្រដែលបានផ្សព្វផ្សាយទេ។</p>
        @endif
    </div>
</section>
