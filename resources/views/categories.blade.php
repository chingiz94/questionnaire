@extends('layout')
@section('title','Категории')
@section('content')
<h1>Категории<span>.</span></h1>
@manager
<form class="filters" method="post" action="/admin/categories">@csrf
<label>Новая категория<input name="title" required minlength="3" maxlength="255" placeholder="Название категории"></label><button class="primary">＋ Добавить</button>
</form>
@endmanager
@foreach($items as $item)
<div class="panel">
<h3>{{ $item->title }}</h3><p>Опросов · {{ $item->polls_count }}</p>
@manager
<div class="tools mt-3">
<form class="tools grow" method="post" action="/admin/categories/{{ $item->id }}">@csrf @method('PUT')
<div class="grow"><input name="title" aria-label="Название" style="margin:0" required value="{{ $item->title }}"></div><button class="ghost">Сохранить</button>
</form>
<x-action url="/admin/categories/{{ $item->id }}" method="DELETE" confirm label="Удалить"/>
</div>@endmanager
</div>
@endforeach
@endsection
