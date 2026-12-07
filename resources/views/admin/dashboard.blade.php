@extends('admin.layout')

@section('title', 'Панель управления')

@section('content')
    <h1>Панель управления</h1>
    <section class="card">
        <p>Добро пожаловать, {{ auth()->user()->name }}.</p>
        @can('manage-system')
            <div class="actions">
                <a class="button" href="{{ route('admin.polls.index') }}">Опросы</a>
                <a class="button secondary" href="{{ route('admin.categories.index') }}">Категории</a>
            </div>
        @else
            <p class="muted">Доступен режим просмотра.</p>
            <div class="actions"><a class="button" href="{{ route('admin.polls.index') }}">Просмотр опросов</a></div>
        @endcan
    </section>
@endsection
