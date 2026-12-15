<form class="filters">
<label>Короткая ссылка<select name="link_id"><option value="">Все ссылки</option>
@foreach($poll->links()->withTrashed()->get() as $link)<option value="{{ $link->id }}" @selected(request('link_id')==$link->id)>{{ $link->name }} · {{ $link->code }} {{ $link->trashed()?'(удалена)':'' }}</option>@endforeach
</select></label>
@include('dates')
@if(isset($items))<label class="pb-3"><input type="checkbox" name="suspicious" value="1" @checked(request('suspicious'))>Подозрительные</label>@endif
<button class="primary">Применить</button><a class="ghost" href="{{ request()->url() }}">Сбросить</a></form>
