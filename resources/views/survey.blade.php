@extends('layout')
@section('title','Опрос')
@section('content')
<form class="public" method="post" action="/{{ $link->code }}" x-data="{valid:false}" x-init="$nextTick(()=>valid=checkSurvey($root))" @input="$nextTick(()=>valid=checkSurvey($root))">
@csrf
<input type="hidden" name="nonce" value="{{ $nonce }}">
<section class="hero">@include('ribbon')
<small>{{ $poll->category->title }}</small><h1>{{ $poll->title }}</h1>
<p class="whitespace-pre-line">{{ $poll->description }}</p></section>
<p>Опрос анонимный. Обязательные вопросы отмечены <span class="on">*</span></p>
@foreach($poll->questions as $q)
@php($key="answers.$q->id")
@php($values=(array)old($key))
<section class="panel" data-required="{{ (int)$q->required }}" data-min="{{ $q->min_choices??1 }}" data-max="{{ $q->max_choices??1 }}">
<h3>{{ $q->position }}. {{ $q->text }} @if($q->required)<span class="on">*</span>@endif</h3>
@if($q->type==='text')
<textarea aria-label="Ответ" name="answers[{{ $q->id }}]" rows="3" maxlength="500" placeholder="Ваш ответ" @required($q->required)>{{ is_string(old($key))?old($key):'' }}</textarea>
@elseif($q->type==='scale')
<div class="tools">
@foreach(range(1,$q->scale_max) as $v)
<label class="choice grow"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $v }}" @checked(in_array($v,$values))>{{ $v }}</label>
@endforeach</div>
@else
@if($q->type==='multiple')<p>Выберите от {{ $q->min_choices }} до {{ $q->max_choices }} вариантов</p>@endif
@foreach($q->options as $o)
<label class="choice"><input type="{{ $q->type==='multiple'?'checkbox':'radio' }}" value="{{ $o->id }}" name="answers[{{ $q->id }}]{{ $q->type==='multiple'?'[]':'' }}" @checked(in_array($o->id,$values))>{{ $o->text }}</label>
@if($o->is_other)
<input data-other="{{ $o->id }}" aria-label="Другое" name="other[{{ $q->id }}]" value="{{ is_string(old('other.'.$q->id))?old('other.'.$q->id):'' }}" placeholder="Уточните ваш ответ" maxlength="100">
@endif
@endforeach
@endif
<p class="field-error">{{ $errors->first($key) ?: $errors->first($key.'.*') ?: $errors->first('other.'.$q->id) }}</p>
</section>
@endforeach
<button class="primary mt-6" :disabled="!valid">Завершить опрос <b>→</b></button>
</form>
@endsection
