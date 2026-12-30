<div class="actions">
@if($site->telegram)<a class="button" href="{{ $site->chat($product->name ?? null) }}">សាកសួរតាម Telegram</a>@endif
@if($site->phone)<a class="button orange" href="tel:{{ preg_replace('/[^0-9+]/','',$site->phone) }}">{{ $site->phone }}</a>@endif
</div>
