<svg class="catalog-accents" viewBox="0 0 240 260" fill="currentColor" aria-hidden="true">
    <path
        d="M40 27Q42 44 54 46Q42 48 40 65Q38 48 26 46Q38 44 40 27ZM203 192Q205 206 215 208Q205 210 203 224Q201 210 191 208Q201 206 203 192Z" />
    <path d="m191 62 8-15m1 23 15-10m-11 21 14-2M44 176l-16-3m18 14-15 7m21 2-9 13" stroke="currentColor"
        stroke-width="3" fill="none" stroke-linecap="round" />
</svg>
<div class="catalog-pack">
    <div class="pouch {{ $style }}">
        <img src="{{ route('media', ['image', $photo]) }}" alt="{{ $photo->alt ?: $entry->name }}"
            loading="{{ $loading }}">
    </div>
</div>