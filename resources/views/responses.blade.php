@extends('layout')
@section('title','Ответы')
@section('content')
@include('tabs')
@include('filters')
<div class="heading"><h2>Ответы <span>{{ $items->total() }}</span></h2><a class="ghost" href="{{ url()->query('/admin/polls/'.$poll->id.'/responses/export',request()->except('page')) }}">Скачать CSV ↓</a></div>
@forelse($items as $item)
<section class="panel">
<div class="tools justify-between"><h3>№ {{ $item->id }} · {{ App\Services\Period::show($item->created_at,'d.m.Y H:i:s') }}</h3>
<span class="tag">{{ $item->elapsed() }}</span>
@if($item->suspicious)<span class="danger">Подозрительное</span>@endif
@if($item->excluded)<span class="danger">Исключено</span>@endif
@manager @unless($poll->trashed())
<x-action url="/admin/responses/{{ $item->id }}" method="PATCH" :label="$item->excluded?'Учитывать':'Исключить'"/>
@endunless @endmanager
</div>
<p>{{ $item->link->name }} · {{ $item->link->code }} {{ $item->link->trashed()?'(удалена)':'' }}</p>
<p>{{ $item->ip }} · {{ $item->agent }}</p>
@foreach($item->answers as $answer)
<p>{{ $answer->prompt }}</p>
<div>{{ $answer->skipped?'Пропуск':$answer->display() }}
@foreach($answer->selections as $choice) @if($choice->other_text!==null) — {{ $choice->other_text }} @endif @endforeach</div>
@endforeach</section>
@empty<p>Ответов пока нет.</p>@endforelse
@include('pager')
@endsection
