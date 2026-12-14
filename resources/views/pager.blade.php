@if($items->hasPages())
<div class="tools mt-5">
@if($items->previousPageUrl())<a class="ghost" href="{{ $items->previousPageUrl() }}">← Назад</a>@endif
<span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
@if($items->nextPageUrl())<a class="ghost" href="{{ $items->nextPageUrl() }}">Далее →</a>@endif
</div>
@endif
