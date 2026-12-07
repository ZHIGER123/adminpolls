@extends('admin.layout')

@section('title', $category->exists ? 'Изменить категорию' : 'Новая категория')

@section('content')
    <h1>{{ $category->exists ? 'Изменить категорию' : 'Новая категория' }}</h1>
    <section class="card">
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists) @method('PUT') @endif
            <label for="title">Заголовок</label>
            <input id="title" name="title" type="text" minlength="3" maxlength="255" value="{{ old('title', $category->title) }}" required autofocus>
            @error('title')<div class="error">{{ $message }}</div>@enderror
            <div class="actions" style="margin-top:1rem;">
                <button class="button" type="submit">{{ $category->exists ? 'Сохранить' : 'Создать' }}</button>
                <a class="button secondary" href="{{ route('admin.categories.index') }}">Отмена</a>
            </div>
        </form>
    </section>
@endsection
