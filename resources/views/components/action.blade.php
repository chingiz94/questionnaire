@props(['url','label','method'=>'POST','confirm'=>false])
<form method="post" action="{{ $url }}" @if($confirm) onsubmit="return window.confirm('Подтвердить удаление?')" @endif>
@csrf @method($method)
{{ $slot }}
<button class="ghost {{ $confirm?'danger':'' }}">{{ $label }}</button></form>
