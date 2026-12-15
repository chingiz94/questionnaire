@extends('layout')
@section('title','Статистика')
@section('content')
@include('tabs')
@include('filters')
<h2 class="mt-8">Учтено прохождений <span>{{ $report['poll']['responses_count'] }}</span></h2>
@foreach($report['questions'] as $q)
<section class="panel">
<h3>{{ $loop->iteration }}. {{ $q['text'] }}</h3>
<p>Ответили {{ $q['answered'] }} @isset($q['skipped']) · Пропустили {{ $q['skipped'] }} @endisset</p>
@if($q['type']==='multiple')<p>Доля от ответивших на вопрос. Сумма может превышать 100 %.</p>@endif
@foreach($q['options']??[] as $option)
<div class="tools justify-between mt-5"><span>{{ $option['text'] }}</span>
<span>{{ $option['count'] }} {{ App\Services\Statistics::word($option['count']) }} · <strong class="on">{{ $option['percent'] }} %</strong></span></div>
<progress max="100" value="{{ $option['percent'] }}"></progress>
@foreach($option['latest']??[] as $value)<p>«{{ $value }}»</p>@endforeach
@endforeach
@if($q['type']==='scale')
<p>Среднее <strong class="on">{{ $q['average']===null?'—':number_format($q['average'],2,',',' ') }}</strong> · Медиана {{ $q['median']??'—' }}</p>
@foreach($q['distribution'] as $score=>$n)
<div class="tools mt-3"><strong class="w-6">{{ $score }}</strong><progress class="flex-1" max="{{ max(1,$q['answered']) }}" value="{{ $n }}"></progress>{{ $n }}</div>
@endforeach
@endif
@foreach($q['latest']??[] as $value)<p>«{{ $value }}»</p>@endforeach
</section>@endforeach
@endsection
