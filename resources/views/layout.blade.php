<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') · Admin Polls</title>
<link rel="stylesheet" href="/app.css"><script src="/app.js" defer></script>
</head>
<body>
@if(request()->is('admin/*') && !request()->is('admin/login'))
<header><nav>@include('logo')
<div class="menu">
@foreach(['polls'=>'Опросы','categories'=>'Категории','archive'=>'Удалённые','audit'=>'Журнал','tokens'=>'API-токены'] as $slug=>$label)
@continue($slug==='tokens' && !auth()->user()->isAdmin())
<a href="/admin/{{ $slug }}" @class(['active'=>request()->is("admin/$slug*")])>{{ $label }}</a>
@endforeach
</div>
<form method="post" action="/admin/logout">@csrf<span>{{ auth()->user()->login }}</span><button class="ghost">Выйти</button></form>
</nav></header>
@endif
<main>
@if(session('success'))<aside role="status">{{ session('success') }}</aside>@endif
@if($errors->any() && !request()->is('admin/login'))<aside class="error" role="alert">{{ $errors->first() }}</aside>@endif
@yield('content')
</main></body></html>
