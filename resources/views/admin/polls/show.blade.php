@extends('admin.layout')

@section('title', $poll->title)

@section('content')
    <div class="actions" style="justify-content:space-between;">
        <h1>{{ $poll->title }}</h1>
        <a class="button secondary" href="{{ route('admin.polls.index') }}">К списку</a>
    </div>
    <section class="card">
        <p><strong>Категория:</strong> {{ $poll->category->title }}</p>
        <p><strong>Статус:</strong> {{ ['draft' => 'Черновик', 'published' => 'Опубликован', 'closed' => 'Закрыт'][$poll->status] ?? $poll->status }}</p>
        <p><strong>Описание:</strong><br>{{ $poll->description }}</p>
        <p class="muted">
            Период:
            {{ $poll->starts_at?->timezone(config('polls.timezone'))->format('d.m.Y H:i') ?? 'не задан' }}
            —
            {{ $poll->ends_at?->timezone(config('polls.timezone'))->format('d.m.Y H:i') ?? 'не задан' }}
            ({{ config('polls.timezone') }})
        </p>
        <h2 class="section-title">Вопросы</h2>
        <ol>
            @forelse ($poll->questions as $question)
                <li style="margin:1rem 0;">
                    <strong>{{ $question->text }}</strong>
                    @if ($question->is_required)<span aria-label="обязательный">*</span>@endif
                    <div class="muted">Тип: {{ ['single' => 'один вариант', 'multiple' => 'несколько вариантов', 'scale' => 'шкала', 'text' => 'свободный ответ'][$question->type] ?? $question->type }}</div>
                    @if (in_array($question->type, ['single', 'multiple'], true))
                        <ul>
                            @foreach ($question->options as $option)<li>{{ $option->text }}</li>@endforeach
                            @if ($question->allow_other)<li>{{ config('polls.other_option.label') }} (до {{ config('polls.other_option.max_length') }} символов)</li>@endif
                        </ul>
                    @elseif ($question->type === 'scale')
                        <div class="muted">Шкала: 1–{{ $question->scale_max }}</div>
                    @endif
                </li>
            @empty
                <li class="muted">Вопросы ещё не добавлены.</li>
            @endforelse
        </ol>
    </section>
@endsection