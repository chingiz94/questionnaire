@extends('layout')
@section('title','API-токены')
@section('content')
<h1>API-токены<span>.</span></h1>
<p>GET /api/polls/{id}/stats · 60 запросов в минуту на токен</p>
@if(session('token'))<aside style="overflow-wrap:anywhere">Скопируйте токен сейчас. Он отображается один раз.<br><code>{{ session('token') }}</code></aside>@endif
<form class="filters" method="post" action="/admin/tokens">@csrf
<label>Название<input name="name" maxlength="64" required></label><button class="primary">Создать токен</button></form>
@foreach($items as $item)
<div class="panel tools justify-between"><div><h3>{{ $item->name }}</h3><p>{{ App\Services\Period::show($item->created_at) }}</p></div>
<x-action url="/admin/tokens/{{ $item->id }}" method="DELETE" label="Отозвать" confirm/></div>
@endforeach
@endsection
