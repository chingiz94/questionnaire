@extends('layout')
@section('title','Опросы')
@section('content')
<section class="hero">
@include('ribbon')
<small>Кабинет организатора</small>
<h1>{{ $archive?'Удалённые опросы':'Мои опросы' }}<span>.</span></h1>
<div class="stats"><strong>{{ $items->total() }}</strong> опросов <i></i> <strong>{{ $categories->count() }}</strong> категорий</div>
</section>
<div class="heading"><h2>{{ $archive?'Архив':'Все опросы' }}</h2>
@manager @unless($archive)<a class="primary" href="/admin/polls/create">＋ Создать опрос</a>@endunless @endmanager</div>
<form class="filters">
<label>Поиск<input type="search" name="search" value="{{ request('search') }}" placeholder="Название опроса"></label>
<label>Категория<select name="category_id"><option value="">Все категории</option>@foreach($categories as $item)<option value="{{ $item->id }}" @selected(request('category_id')==$item->id)>{{ $item->title }}</option>@endforeach</select></label>
<label>Статус<select name="status"><option value="">Все статусы</option>@foreach(App\Models\Poll::LABELS as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Сортировка<select name="sort">@foreach(['new'=>'Сначала новые','old'=>'Сначала старые','most'=>'Больше ответов','least'=>'Меньше ответов'] as $k=>$v)<option value="{{ $k }}" @selected(request('sort')===$k)>{{ $v }}</option>@endforeach</select></label>
<button class="primary">Применить</button><a href="{{ request()->url() }}" class="ghost">Сбросить</a></form>
<section class="list">
@forelse($items as $poll)
<a class="row" href="/admin/polls/{{ $poll->id }}">
<time>{{ App\Services\Period::show($poll->created_at,'d') }}<em>{{ App\Services\Period::show($poll->created_at,'m') }}</em></time>
<div><h3>{{ $poll->title }}</h3><p>{{ $poll->category->title }}</p></div>
<span class="tag {{ $poll->status }}">{{ $poll::LABELS[$poll->status] }}</span>
<div class="count">{{ $poll->submissions_count }}<p>Ответы</p></div><b class="arrow">→</b></a>
@empty<p>Опросов не найдено.</p>@endforelse</section>
@include('pager')
@endsection
