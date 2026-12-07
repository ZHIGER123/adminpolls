@extends('admin.layout')

@section('title', 'Удалённые опросы')

@section('content')
    <div class="actions" style="justify-content:space-between;">
        <h1>Удалённые опросы</h1>
        <a class="button secondary" href="{{ route('admin.polls.index') }}">Назад к опросам</a>
    </div>
    <section class="card">
        <p class="muted">Восстановление удалённых опросов недоступно. Ответы и статистика сохраняются.</p>
        <div style="overflow-x:auto;">
            <table>
                <thead><tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Ответы</th><th>Удалён</th></tr></thead>
                <tbody>
                    @forelse ($polls as $poll)
                        <tr>
                            <td>{{ $poll->title }}</td>
                            <td>{{ $poll->category->title }}</td>
                            <td>{{ ['draft' => 'Черновик', 'published' => 'Опубликован', 'closed' => 'Закрыт'][$poll->status] ?? $poll->status }}</td>
                            <td>{{ $poll->responses_count }}</td>
                            <td>{{ $poll->deleted_at->timezone(config('polls.timezone'))->format('d.m.Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Удалённых опросов пока нет.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $polls->links() }}</div>
    </section>
@endsection