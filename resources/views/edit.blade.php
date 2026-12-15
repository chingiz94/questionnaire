@extends('layout')
@section('title','Конструктор')
@section('content')
@php($draft=!$poll->exists||$poll->status==='draft')
<a class="back" href="/admin/polls{{ $poll->exists?'/'.$poll->id:'' }}">← Назад</a>
<h2>{{ $poll->exists?'Редактирование':'Новый опрос' }}</h2>
<p>{{ $draft?'Сохраните черновик, затем опубликуйте его на странице обзора.':($answered?'Уже есть ответы. Можно менять тексты и сроки.':'Можно менять тексты, порядок вопросов, категорию и сроки.') }}</p>
<form method="post" action="/admin/polls{{ $poll->exists?'/'.$poll->id:'' }}">
@csrf
@if($poll->exists) @method('PUT') @endif
<div class="panel">
<label>Название<input name="title" maxlength="255" minlength="3" required value="{{ old('title',$poll->title) }}"></label>
<label>Описание<textarea name="description" maxlength="2000" required>{{ old('description',$poll->description) }}</textarea></label>
@if($answered)<input type="hidden" name="category_id" value="{{ $poll->category_id }}">@endif
<label>Категория<select name="category_id" @disabled($answered) required>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id',$poll->category_id)==$c->id)>{{ $c->title }}</option>@endforeach
</select></label>
<div class="pair">
@foreach(['starts_at'=>'Начало','ends_at'=>'Окончание'] as $field=>$label)
<label>{{ $label }} · Ташкент<input type="datetime-local" name="{{ $field }}" value="{{ old($field,App\Services\Period::show($poll->$field,'Y-m-d\TH:i')) }}"></label>
@endforeach</div>
</div>
<div id="questions" data-rows="{{ json_encode(old('questions',$questions)) }}" data-errors="{{ json_encode($errors->toArray()) }}" data-draft="{{ (int)$draft }}"></div>
<div class="actions flex-wrap">
@if($draft)<button class="ghost" type="button" id="add-question">＋ Добавить вопрос</button>@endif
<button class="primary">Сохранить</button></div>
</form>
<template id="question">
<section class="panel">
<div class="tools justify-between"><small></small>
<div class="tools">
@unless($answered)
<button type="button" class="ghost" data-action="up" aria-label="Выше">↑</button>
<button type="button" class="ghost" data-action="down" aria-label="Ниже">↓</button>
@endunless
@if($draft)<button type="button" class="ghost danger" data-action="remove">Удалить вопрос</button>@endif
</div></div>
<input type="hidden" data-field="id">
<label>Текст вопроса<input required data-field="text" maxlength="255"></label>
<label>Тип<select data-field="type" @disabled(!$draft)>
<option value="single">Один вариант</option><option value="multiple">Несколько вариантов</option><option value="scale">Шкала</option><option value="text">Свободный ответ</option>
</select></label>
<label><input type="checkbox" data-field="required" @disabled(!$draft)>Обязательный вопрос</label>
<label data-types="scale">Максимум шкалы<select data-field="scale_max" @disabled(!$draft)><option>5</option><option>10</option></select></label>
<div class="pair" data-types="multiple">
<label>Минимум<input type="number" data-field="min_choices" min="1" @readonly(!$draft) required></label>
<label>Максимум<input type="number" data-field="max_choices" min="1" @readonly(!$draft) required></label>
</div>
<div data-types="single multiple">
<div class="options"></div>
@if($draft)<div class="tools mt-4">
<button type="button" class="ghost" data-action="add">＋ Вариант</button>
<button type="button" class="ghost" data-action="other">＋ Другое</button></div>@endif
</div>
</section>
</template>
<template id="option">
<div class="tools mt-3">
<input type="hidden" data-field="id">
<input type="hidden" data-field="is_other">
<div class="grow"><input data-field="text" maxlength="128" required></div>
@if($draft)<button type="button" class="ghost" aria-label="Убрать вариант">×</button>@endif
</div>
</template>
@endsection
