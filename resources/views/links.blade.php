@extends('layout')
@section('title','Ссылки')
@section('content')
@include('tabs')
@manager
<form class="filters" method="post" action="/admin/polls/{{ $poll->id }}/links">
@csrf
<label>Название<input name="name" maxlength="64" required value="{{ old('name') }}" placeholder="Например, Telegram"></label>
<label>Лимит прохождений<input name="quota" type="number" min="1" placeholder="Без лимита" value="{{ old('quota') }}"></label>
<label>Действует до (Ташкент)<input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}"></label>
<button class="primary">＋ Создать ссылку</button></form>
@endmanager
@forelse($links as $link)
<div class="panel">
<div class="tools justify-between"><h3>{{ $link->name }}</h3><span class="tag">{{ $link->state() }}</span></div>
<a class="report" target="_blank" rel="noopener" href="/{{ $link->code }}">{{ url($link->code) }} ↗</a>
<p>Переходы · {{ $link->visits }}　 Прохождения · {{ $link->completed }}　 Конверсия · {{ $link->visits ? number_format(100*$link->completed/$link->visits,1,',',' ').' %' : '—' }}　 Осталось · {{ $link->quota===null?'∞':$link->quota-$link->completed }}</p>
@if($link->expires_at)<p>До {{ App\Services\Period::show($link->expires_at) }}</p>@endif
@manager
<div class="tools mt-4">
<x-action url="/admin/links/{{ $link->id }}" method="PATCH" :label="$link->active?'Отключить':'Активировать'"/>
<x-action url="/admin/links/{{ $link->id }}" method="DELETE" confirm label="Удалить"/></div>
@endmanager</div>
@empty<p>Ссылок пока нет.</p>@endforelse
@endsection
