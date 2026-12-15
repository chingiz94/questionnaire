@extends('layout')
@section('title','Обзор')
@section('content')
@include('tabs')
@php($base='/admin/polls/'.$poll->id)
<div class="panel">
<small>{{ $poll->trashed()?'Удалён':$poll::LABELS[$poll->status] }} · {{ $poll->category->title }}</small>
<p class="whitespace-pre-line">{{ $poll->description }}</p>
<p>{{ App\Services\Period::show($poll->starts_at)??'Без даты начала' }} — {{ App\Services\Period::show($poll->ends_at)??'Без даты окончания' }} · Ответов {{ $poll->submissions_count }}</p>
@manager
@unless($poll->trashed())
<div class="tools mt-5">
<a class="ghost" href="{{ $base }}/edit">Изменить</a>
<x-action url="{{ $base }}/status" method="PATCH" :label="$poll->status==='published'?'Закрыть':'Опубликовать'"><input type="hidden" name="status" value="{{ $poll->status==='published'?'closed':'published' }}"></x-action>
<x-action url="{{ $base }}/copy" label="Копировать"/>
<x-action url="{{ $base }}" method="DELETE" label="Удалить" confirm/>
</div>@endunless @endmanager
</div>
@foreach($poll->questions as $q)
<div class="panel"><h3>{{ $q->position }}. {{ $q->text }} {{ $q->required?'*':'' }}</h3>
<p>{{ match($q->type){'text'=>'Свободный ответ','scale'=>'Шкала от 1 до '.$q->scale_max,'single'=>'Один вариант','multiple'=>"Выбор от $q->min_choices до $q->max_choices"} }}</p>
@foreach($q->options as $o)<p>• {{ $o->text }} {{ $o->is_other?'(с пояснением)':'' }}</p>@endforeach</div>
@endforeach
@endsection
