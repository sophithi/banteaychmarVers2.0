@if($items->hasPages())
    <nav class="actions pagination">
        @if($items->previousPageUrl())<a class="button" href="{{ $items->previousPageUrl() }}">←
        មុន</a>@endif
        <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())<a class="button"
        href="{{ $items->nextPageUrl() }}">បន្ទាប់ →</a>@endif
    </nav>
@endif