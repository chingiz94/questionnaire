@extends('layout')
@section('title','Конструктор')
@section('content')
@php($draft=!$poll->exists||$poll->status==='draft')
<a class="back" href="/admin/polls{{ $poll->exists?'/'.$poll->id:'' }}">← Назад</a>
<h2>{{ $poll->exists?'Редактирование':'Новый опрос' }}</h2>
<p>{{ $draft?'Сохраните черновик, затем опубликуйте его на странице обзора.':($answered?'Уже есть ответы. Можно менять тексты и сроки.':'Можно менять тексты, порядок вопросов, категорию и сроки.') }}</p>
<form method="post" action="/admin/polls{{ $poll->exists?'/'.$poll->id:'' }}" x-data="builder(@js(old('questions',$questions)), @js($errors->toArray()))">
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
<template x-for="(q,i) in rows" :key="i">
<section class="panel">
<div class="tools justify-between"><small x-text="'Вопрос '+(i+1)"></small>
<div class="tools">
@unless($answered)
<button type="button" class="ghost" @click="move(i,-1)" :disabled="!i" aria-label="Выше">↑</button>
<button type="button" class="ghost" @click="move(i,1)" :disabled="i===rows.length-1" aria-label="Ниже">↓</button>
@endunless
@if($draft)<button type="button" class="ghost danger" :disabled="rows.length===1" @click="rows.splice(i,1)">Удалить вопрос</button>@endif
</div></div>
<input type="hidden" :name="'questions['+i+'][id]'" :value="q.id||''">
<label>Текст вопроса<input required :name="'questions['+i+'][text]'" x-model="q.text" maxlength="255"></label>
<p class="field-error" x-text="error(i,'text')"></p>
<input type="hidden" :name="'questions['+i+'][type]'" :value="q.type">
<label>Тип<select x-model="q.type" @change="change(q,$event.target.value)" @disabled(!$draft)>
<option value="single">Один вариант</option><option value="multiple">Несколько вариантов</option><option value="scale">Шкала</option><option value="text">Свободный ответ</option>
</select></label>
<input type="hidden" :name="'questions['+i+'][required]'" :value="Number(q.required)">
<label><input type="checkbox" x-model="q.required" @disabled(!$draft)>Обязательный вопрос</label>
<template x-if="q.type==='scale'"><label>Максимум шкалы
<input type="hidden" :name="'questions['+i+'][scale_max]'" :value="q.scale_max">
<select x-model="q.scale_max" @disabled(!$draft)><option>5</option><option>10</option></select></label></template>
<template x-if="q.type==='multiple'"><div class="pair">
@foreach(['min_choices'=>'Минимум','max_choices'=>'Максимум'] as $field=>$label)
<label>{{ $label }}<input type="number" :name="'questions['+i+'][{{ $field }}]'" x-model="q.{{ $field }}" min="1" :max="q.options.length" @readonly(!$draft) required><span class="field-error" x-text="error(i,'{{ $field }}')"></span></label>
@endforeach</div></template>
<template x-if="['single','multiple'].includes(q.type)"><div>
<template x-for="(o,j) in q.options" :key="j">
<div>
<input type="hidden" :name="'questions['+i+'][options]['+j+'][id]'" :value="o.id||''">
<input type="hidden" :name="'questions['+i+'][options]['+j+'][is_other]'" :value="Number(o.is_other)">
<div class="tools mt-3"><div class="grow"><input :name="'questions['+i+'][options]['+j+'][text]'" :placeholder="'Вариант '+(j+1)" :readonly="o.is_other" x-model="o.text" maxlength="128" required></div>
@if($draft)<button type="button" class="ghost" aria-label="Убрать вариант" @click="q.options.splice(j,1)">×</button>@endif</div>
<p class="field-error" x-text="error(i,'options.'+j+'.text')"></p>
</div>
</template>
<p class="field-error" x-text="error(i,'options')"></p>
@if($draft)<div class="tools mt-4" x-show="q.options.length<6">
<button type="button" class="ghost" @click="q.options.push(option())">＋ Вариант</button>
<button type="button" class="ghost" x-show="!q.options.some(o=>o.is_other)" @click="q.options.push(option(true))">＋ Другое</button></div>@endif
</div></template>
</section></template>
<div class="actions flex-wrap">
@if($draft)<button class="ghost" type="button" @click="add">＋ Добавить вопрос</button>@endif
<button class="primary">Сохранить</button></div></form>
@endsection
