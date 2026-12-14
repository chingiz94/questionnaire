@php($base='/admin/polls/'.$poll->id)
<a class="back" href="{{ $poll->trashed()?'/admin/archive':'/admin/polls' }}">← К списку</a>
<h2>{{ $poll->title }}</h2>
<div class="tools mt-5 mb-6">
@foreach([''=>'Обзор','/links'=>'Ссылки','/responses'=>'Ответы','/stats'=>'Статистика'] as $suffix=>$label)
@continue($poll->trashed() && $suffix==='/links')
<a class="{{ request()->is(ltrim($base.$suffix,'/'))?'primary':'ghost' }}" href="{{ $base.$suffix }}">{{ $label }}</a>
@endforeach</div>
