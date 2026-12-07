@extends('admin.layout')

@section('title', 'Категории')

@section('content')
    <div class="actions" style="justify-content:space-between; margin-bottom:1rem;">
        <h1 style="margin:0;">Категории</h1>
        <a class="button" href="{{ route('admin.categories.create') }}">Добавить категорию</a>
    </div>
    <section class="card">
        @if ($categories->isEmpty())
            <p class="muted">Категорий пока нет.</p>
        @else
            <table>
                <thead><tr><th>Название</th><th>Опросов</th><th>Действия</th></tr></thead>
                <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->title }}</td>
                        <td>{{ $category->polls_count }}</td>
                        <td><div class="actions">
                            <a href="{{ route('admin.categories.edit', $category) }}">Изменить</a>
                            <form class="inline" method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?')">
                                @csrf @method('DELETE')<button class="button danger" type="submit">Удалить</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
