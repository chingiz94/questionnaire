@extends('layout')
@section('title','Журнал')
@section('content')
<h1>Журнал действий<span>.</span></h1>
<form class="filters"><label>Сотрудник<select name="user_id"><option value="">Все</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user_id')==$u->id)>{{ $u->login }}</option>@endforeach</select></label>
<label>Сущность<select name="entity"><option value="">Все</option>@foreach($entities as $entity)<option @selected(request('entity')===$entity)>{{ $entity }}</option>@endforeach</select></label>
@include('dates')
<button class="primary">Применить</button><a class="ghost" href="/admin/audit">Сбросить</a></form>
@forelse($items as $item)
<details class="panel"><summary class="cursor-pointer">{{ App\Services\Period::show($item->created_at,'d.m.Y H:i:s') }} · {{ $item->user->login }} · {{ $item->ip }} · {{ $item->action }} · {{ $item->entity }} #{{ $item->entity_id }}</summary>
@foreach(['before'=>'Было','after'=>'Стало'] as $k=>$label)<p>{{ $label }}</p><pre class="whitespace-pre-wrap">{{ json_encode($item->$k,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>@endforeach</details>
@empty<p>Записей пока нет.</p>@endforelse
@include('pager')
@endsection
