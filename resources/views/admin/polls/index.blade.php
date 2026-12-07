@extends('admin.layout')

@section('title', 'Опросы')

@section('content')
    <div class="actions" style="justify-content:space-between; margin-bottom:1rem;">
        <h1 style="margin:0;">Опросы</h1>
        @can('manage-system')
            <a class="button" href="{{ route('admin.polls.create') }}">Создать опрос</a>
        @endcan
    </div>

    <section class="card">
        <form class="filters" method="GET" action="{{ route('admin.polls.index') }}">
            <div>
                <label for="search">Поиск по заголовку</label>
                <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="255">
            </div>
            <div>
                <label for="category">Категория</label>
                <select id="category" name="category">
                    <option value="">Все категории</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <option value="">Все статусы</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Черновик</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>Опубликован</option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Закрыт</option>
                </select>
            </div>
            <div>
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    <option value="created_at" @selected(($filters['sort'] ?? '') === 'created_at' || empty($filters['sort']))>Дата создания</option>
                    <option value="responses_count" @selected(($filters['sort'] ?? '') === 'responses_count')>Количество ответов</option>
                </select>
            </div>
            <div class="actions">
                <button class="button" type="submit">Применить</button>
                <a class="button secondary" href="{{ route('admin.polls.index') }}">Сбросить</a>
            </div>
        </form>

        <p style="margin:.8rem 0 0;"><a href="{{ route('admin.polls.trash') }}">Удалённые опросы</a></p>

        <div style="overflow-x:auto; margin-top:1rem;">
            <table>
                <thead>
                    <tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Ответы</th><th>Создан</th><th>Действия</th></tr>
                </thead>
                <tbody>
                    @forelse ($polls as $poll)
                        <tr>
                            <td>{{ $poll->title }}</td>
                            <td>{{ $poll->category->title }}</td>
                            <td>
                                <span class="badge">{{ ['draft' => 'Черновик', 'published' => 'Опубликован', 'closed' => 'Закрыт'][$poll->status] ?? $poll->status }}</span>
                            </td>
                            <td>{{ $poll->responses_count }}</td>
                            <td>{{ $poll->created_at->timezone(config('polls.timezone'))->format('d.m.Y H:i') }}</td>
                            <td>
                                <div class="actions">
                                    @can('manage-system')
                                        <a href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>
                                        <form class="inline" method="POST" action="{{ route('admin.polls.duplicate', $poll) }}">@csrf<button class="button secondary" type="submit">Копировать</button></form>
                                        @if ($poll->status === 'draft' || $poll->status === 'closed')
                                            <form class="inline" method="POST" action="{{ route('admin.polls.status', $poll) }}">@csrf<input type="hidden" name="status" value="published"><button class="button secondary" type="submit">Опубликовать</button></form>
                                        @elseif ($poll->status === 'published')
                                            <form class="inline" method="POST" action="{{ route('admin.polls.status', $poll) }}">@csrf<input type="hidden" name="status" value="closed"><button class="button secondary" type="submit">Закрыть</button></form>
                                        @endif
                                        <form class="inline" method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Переместить опрос в удалённые?')">
                                            @csrf @method('DELETE')<button class="button danger" type="submit">Удалить</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.polls.show', $poll) }}">Просмотр</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Опросы не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $polls->links() }}</div>
    </section>
@endsection