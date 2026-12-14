@extends('layout')
@section('title','Вход')
@section('content')
<div class="login">
<section class="art">
@include('logo')
<div class="intro"><small>Кабинет организатора</small><h1>Admin<br>Polls<span>.</span></h1></div>
@include('ribbon')
<div class="signature">WORLDSKILLS &nbsp; / &nbsp; POLLS</div>
</section>
<section class="access">
<form method="post" action="/admin/login">
@csrf
<div class="stripes"></div>
<h2>Вход</h2>
<p>Войдите, чтобы работать с опросами.</p>
@if($errors->any())<aside class="error" role="alert">{{ $errors->first() }}</aside>@endif
<label>Логин<input name="login" placeholder="Введите логин" autocomplete="username" value="{{ old('login') }}" required></label>
<label>Пароль<span class="password" x-data="{show:false}"><input name="password" type="password" :type="show?'text':'password'" placeholder="Введите пароль" autocomplete="current-password" required><button type="button" aria-label="Показать пароль" :aria-pressed="show" @click="show=!show" id="eye"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
<button class="primary">Войти <b>→</b></button>
</form>
</section></div>
@endsection
