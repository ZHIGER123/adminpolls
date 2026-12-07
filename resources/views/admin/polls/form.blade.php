@extends('admin.layout')

@php
    $formQuestions = old('questions', $questions);
@endphp

@section('title', $poll->exists ? 'Редактирование опроса' : 'Новый опрос')

@section('content')
    <h1>{{ $poll->exists ? 'Редактирование опроса' : 'Новый опрос' }}</h1>
    <section class="card">
        @if ($errors->any())
            <div class="error-box" role="alert">
                Проверьте поля формы. Сохранённые значения не потеряны.
                <ul style="margin-bottom:0;">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if ($structureLocked)
            <p class="muted">
                Опубликованный опрос нельзя менять структурно. @if ($hasResponses) При наличии ответов разрешено менять только заголовок, описание, период и тексты вопросов/вариантов. @else Можно менять категорию и порядок вопросов, но нельзя добавлять/удалять вопросы и варианты или менять их тип и параметры. @endif
            </p>
        @endif

        <form method="POST" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" id="poll-form">
            @csrf
            @if ($poll->exists) @method('PUT') @endif
            <label for="title">Заголовок</label>
            <input id="title" name="title" value="{{ old('title', $poll->title) }}" minlength="3" maxlength="255" required>
            @error('title')<div class="field-error">{{ $message }}</div>@enderror

            <label for="description">Описание</label>
            <textarea id="description" name="description" maxlength="2000" required>{{ old('description', $poll->description) }}</textarea>
            @error('description')<div class="field-error">{{ $message }}</div>@enderror

            <label for="category_id">Категория</label>
            <select id="category_id" name="category_id" @disabled($hasResponses) required>
                <option value="">Выберите категорию</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $poll->category_id) === (string) $category->id)>{{ $category->title }}</option>
                @endforeach
            </select>
            @if ($hasResponses)<input type="hidden" name="category_id" value="{{ old('category_id', $poll->category_id) }}">@endif
            @error('category_id')<div class="field-error">{{ $message }}</div>@enderror

            <div class="field-row">
                <div>
                    <label for="starts_at">Начало ({{ config('polls.timezone') }})</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $poll->starts_at?->timezone(config('polls.timezone'))->format('Y-m-d\TH:i')) }}">
                    @error('starts_at')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="ends_at">Окончание ({{ config('polls.timezone') }})</label>
                    <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $poll->ends_at?->timezone(config('polls.timezone'))->format('Y-m-d\TH:i')) }}">
                    @error('ends_at')<div class="field-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="actions" style="justify-content:space-between; margin:1.5rem 0 .75rem;">
                <h2 class="section-title">Вопросы</h2>
                @unless ($structureLocked)<button class="button secondary" type="button" id="add-question">Добавить вопрос</button>@endunless
            </div>
            @error('questions')<div class="field-error">{{ $message }}</div>@enderror

            <div class="stack" id="questions">
                @foreach ($formQuestions as $index => $question)
                    @php
                        $options = $question['options'] ?? [];
                        if (! is_array($options)) $options = [];
                    @endphp
                    <fieldset class="question-card question" data-index="{{ $index }}" @if ($structureLocked) data-locked="true" @endif>
                        @if (!empty($question['id']))<input type="hidden" name="questions[{{ $index }}][id]" value="{{ $question['id'] }}">@endif
                        <div class="question-head">
                            <strong>Вопрос <span class="question-number">{{ $loop->iteration }}</span></strong>
                            @unless ($structureLocked)
                                <div class="actions">
                                    <button class="button secondary move-question-up" type="button" aria-label="Переместить вопрос вверх">↑</button>
                                    <button class="button secondary move-question-down" type="button" aria-label="Переместить вопрос вниз">↓</button>
                                    <button class="button danger remove-question" type="button">Удалить вопрос</button>
                                </div>
                            @endunless
                        </div>
                        <label for="question-{{ $index }}-text">Текст вопроса</label>
                        <input id="question-{{ $index }}-text" name="questions[{{ $index }}][text]" value="{{ $question['text'] ?? '' }}" minlength="3" maxlength="255" required>
                        @error("questions.$index.text")<div class="field-error">{{ $message }}</div>@enderror

                        <div class="field-row">
                            <div>
                                <label for="question-{{ $index }}-type">Тип</label>
                                <select class="question-type" id="question-{{ $index }}-type" name="questions[{{ $index }}][type]" @disabled($structureLocked)>
                                    @foreach (['single' => 'Один вариант', 'multiple' => 'Несколько вариантов', 'scale' => 'Шкала', 'text' => 'Свободный ответ'] as $type => $label)
                                        <option value="{{ $type }}" @selected(($question['type'] ?? 'single') === $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if ($structureLocked)<input type="hidden" name="questions[{{ $index }}][type]" value="{{ $question['type'] }}">@endif
                            </div>
                            <div>
                                <label class="checkbox-line"><input type="hidden" name="questions[{{ $index }}][is_required]" value="0"><input type="checkbox" name="questions[{{ $index }}][is_required]" value="1" @checked((bool) ($question['is_required'] ?? true)) @disabled($structureLocked)> Обязательный вопрос</label>
                                @if ($structureLocked)<input type="hidden" name="questions[{{ $index }}][is_required]" value="{{ (int) ($question['is_required'] ?? true) }}">@endif
                            </div>
                        </div>

                        <div class="option-settings">
                            <label>Варианты ответа</label>
                            <div class="options">
                                @foreach ($options as $optionIndex => $option)
                                    @php $optionText = is_array($option) ? ($option['text'] ?? '') : $option; @endphp
                                    <div class="option-row">
                                        @if (is_array($option) && !empty($option['id']))<input type="hidden" name="questions[{{ $index }}][options][{{ $optionIndex }}][id]" value="{{ $option['id'] }}">@endif
                                        <input name="questions[{{ $index }}][options][{{ $optionIndex }}][text]" value="{{ $optionText }}" maxlength="128" aria-label="Текст варианта ответа">
                                        @unless ($structureLocked)
                                            <div class="actions">
                                                <button class="button secondary move-option-up" type="button" aria-label="Переместить вариант вверх">↑</button>
                                                <button class="button secondary move-option-down" type="button" aria-label="Переместить вариант вниз">↓</button>
                                                <button class="button secondary remove-option" type="button">Убрать</button>
                                            </div>
                                        @endunless
                                    </div>
                                    @error("questions.$index.options.$optionIndex.text")<div class="field-error">{{ $message }}</div>@enderror
                                @endforeach
                            </div>
                            @error("questions.$index.options")<div class="field-error">{{ $message }}</div>@enderror
                            @unless ($structureLocked)<button class="button secondary add-option" type="button" style="margin-top:.5rem;">Добавить вариант</button>@endunless
                            <label class="checkbox-line"><input type="hidden" name="questions[{{ $index }}][allow_other]" value="0"><input class="allow-other" type="checkbox" name="questions[{{ $index }}][allow_other]" value="1" @checked((bool) ($question['allow_other'] ?? false)) @disabled($structureLocked)> Добавить вариант «Другое»</label>
                            @if ($structureLocked)<input type="hidden" name="questions[{{ $index }}][allow_other]" value="{{ (int) ($question['allow_other'] ?? false) }}">@endif
                            @error("questions.$index.allow_other")<div class="field-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="multiple-settings field-row">
                            <div><label>Минимум выбранных</label><input type="number" class="min-choices" name="questions[{{ $index }}][min_choices]" min="1" max="6" value="{{ $question['min_choices'] ?? 1 }}" @disabled($structureLocked && ($question['type'] ?? '') === 'multiple')></div>
                            <div><label>Максимум выбранных</label><input type="number" class="max-choices" name="questions[{{ $index }}][max_choices]" min="1" max="6" value="{{ $question['max_choices'] ?? 2 }}" @disabled($structureLocked && ($question['type'] ?? '') === 'multiple')></div>
                            @if ($structureLocked && ($question['type'] ?? '') === 'multiple')
                                <input type="hidden" name="questions[{{ $index }}][min_choices]" value="{{ $question['min_choices'] }}">
                                <input type="hidden" name="questions[{{ $index }}][max_choices]" value="{{ $question['max_choices'] }}">
                            @endif
                        </div>
                        <div class="scale-settings">
                            <label>Максимум шкалы</label>
                            <select name="questions[{{ $index }}][scale_max]" @disabled($structureLocked && ($question['type'] ?? '') === 'scale')>
                                <option value="5" @selected((int) ($question['scale_max'] ?? 5) === 5)>1–5</option>
                                <option value="10" @selected((int) ($question['scale_max'] ?? 5) === 10)>1–10</option>
                            </select>
                            @if ($structureLocked && ($question['type'] ?? '') === 'scale')<input type="hidden" name="questions[{{ $index }}][scale_max]" value="{{ $question['scale_max'] }}">@endif
                            @error("questions.$index.scale_max")<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="actions" style="margin-top:1.25rem;">
                <button class="button" type="submit">Сохранить</button>
                <a class="button secondary" href="{{ route('admin.polls.index') }}">Назад</a>
            </div>
        </form>
    </section>

    @unless ($structureLocked)
        <template id="question-template">
            <fieldset class="question-card question" data-index="__INDEX__">
                <div class="question-head"><strong>Вопрос <span class="question-number"></span></strong><div class="actions"><button class="button secondary move-question-up" type="button" aria-label="Переместить вопрос вверх">↑</button><button class="button secondary move-question-down" type="button" aria-label="Переместить вопрос вниз">↓</button><button class="button danger remove-question" type="button">Удалить вопрос</button></div></div>
                <label>Текст вопроса</label><input name="questions[__INDEX__][text]" minlength="3" maxlength="255" required>
                <div class="field-row">
                    <div><label>Тип</label><select class="question-type" name="questions[__INDEX__][type]"><option value="single">Один вариант</option><option value="multiple">Несколько вариантов</option><option value="scale">Шкала</option><option value="text">Свободный ответ</option></select></div>
                    <div><label class="checkbox-line"><input type="hidden" name="questions[__INDEX__][is_required]" value="0"><input type="checkbox" name="questions[__INDEX__][is_required]" value="1" checked> Обязательный вопрос</label></div>
                </div>
                <div class="option-settings">
                    <label>Варианты ответа</label><div class="options"></div>
                    <button class="button secondary add-option" type="button" style="margin-top:.5rem;">Добавить вариант</button>
                    <label class="checkbox-line"><input type="hidden" name="questions[__INDEX__][allow_other]" value="0"><input class="allow-other" type="checkbox" name="questions[__INDEX__][allow_other]" value="1"> Добавить вариант «Другое»</label>
                </div>
                <div class="multiple-settings field-row">
                    <div><label>Минимум выбранных</label><input type="number" class="min-choices" name="questions[__INDEX__][min_choices]" min="1" max="6" value="1"></div>
                    <div><label>Максимум выбранных</label><input type="number" class="max-choices" name="questions[__INDEX__][max_choices]" min="1" max="6" value="2"></div>
                </div>
                <div class="scale-settings"><label>Максимум шкалы</label><select name="questions[__INDEX__][scale_max]"><option value="5">1–5</option><option value="10">1–10</option></select></div>
            </fieldset>
        </template>
        <template id="option-template"><div class="option-row"><input name="__NAME__" maxlength="128" aria-label="Текст варианта ответа" required><div class="actions"><button class="button secondary move-option-up" type="button" aria-label="Переместить вариант вверх">↑</button><button class="button secondary move-option-down" type="button" aria-label="Переместить вариант вниз">↓</button><button class="button secondary remove-option" type="button">Убрать</button></div></div></template>
        <script>
            (() => {
                const list = document.getElementById('questions');
                if (!list) return;
                let nextIndex = Math.max(-1, ...Array.from(list.querySelectorAll('.question')).map((item) => Number(item.dataset.index))) + 1;
                const renumber = () => list.querySelectorAll('.question').forEach((item, i) => {
                    item.dataset.index = String(i);
                    item.querySelector('.question-number').textContent = String(i + 1);
                    item.querySelectorAll('[name]').forEach((control) => {
                        control.name = control.name.replace(/^questions\[\d+\]/, `questions[${i}]`);
                    });
                    item.querySelectorAll('.option-row').forEach((row, optionIndex) => {
                        row.querySelectorAll('[name]').forEach((control) => {
                            control.name = control.name.replace(/\[options\]\[\d+\]/, `[options][${optionIndex}]`);
                        });
                    });
                });
                const updateType = (item) => {
                    const type = item.querySelector('.question-type').value;
                    const isChoice = ['single', 'multiple'].includes(type);
                    item.querySelector('.option-settings').hidden = !isChoice;
                    item.querySelectorAll('.option-settings input, .option-settings button').forEach((control) => control.disabled = !isChoice);
                    item.querySelector('.multiple-settings').hidden = type !== 'multiple';
                    item.querySelectorAll('.multiple-settings input').forEach((control) => control.disabled = type !== 'multiple');
                    item.querySelector('.scale-settings').hidden = type !== 'scale';
                    item.querySelectorAll('.scale-settings select').forEach((control) => control.disabled = type !== 'scale');
                    item.querySelectorAll('.options input[name$="[text]"]').forEach((input) => input.required = ['single', 'multiple'].includes(type));
                };
                const addOption = (item, value = '') => {
                    const optionIndex = item.querySelectorAll('.option-row').length;
                    const questionIndex = item.dataset.index;
                    const template = document.getElementById('option-template').innerHTML.trim();
                    const node = document.createElement('div');
                    node.innerHTML = template.replace('__NAME__', `questions[${questionIndex}][options][${optionIndex}][text]`);
                    const row = node.firstElementChild;
                    row.querySelector('input').value = value;
                    item.querySelector('.options').append(row);
                    renumber();
                };
                const init = (item) => {
                    item.querySelector('.question-type')?.addEventListener('change', () => updateType(item));
                    item.querySelector('.add-option')?.addEventListener('click', () => addOption(item));
                    item.addEventListener('click', (event) => {
                        if (event.target.closest('.remove-question')) {
                            if (list.querySelectorAll('.question').length > 1) item.remove();
                            renumber();
                        }
                        if (event.target.closest('.remove-option')) {
                            const rows = item.querySelectorAll('.option-row');
                            if (rows.length > 1) {
                                event.target.closest('.option-row').remove();
                                renumber();
                            }
                        }
                        if (event.target.closest('.move-question-up') && item.previousElementSibling) {
                            item.parentNode.insertBefore(item, item.previousElementSibling);
                            renumber();
                        }
                        if (event.target.closest('.move-question-down') && item.nextElementSibling) {
                            item.parentNode.insertBefore(item.nextElementSibling, item);
                            renumber();
                        }
                        const row = event.target.closest('.option-row');
                        if (row && event.target.closest('.move-option-up') && row.previousElementSibling) {
                            row.parentNode.insertBefore(row, row.previousElementSibling);
                            renumber();
                        } else if (row && event.target.closest('.move-option-down') && row.nextElementSibling) {
                            row.parentNode.insertBefore(row.nextElementSibling, row);
                            renumber();
                        }
                    });
                    updateType(item);
                };
                list.querySelectorAll('.question').forEach(init);
                document.getElementById('add-question')?.addEventListener('click', () => {
                    const html = document.getElementById('question-template').innerHTML.replaceAll('__INDEX__', String(nextIndex));
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = html.trim();
                    const item = wrapper.firstElementChild;
                    item.dataset.index = String(nextIndex++);
                    list.append(item);
                    addOption(item);
                    addOption(item);
                    init(item);
                    renumber();
                });
                renumber();
            })();
        </script>
    @endunless
    @if ($structureLocked)
        <script>
            document.querySelectorAll('.question').forEach((item) => {
                const type = item.querySelector('.question-type').value;
                const choices = ['single', 'multiple'].includes(type);
                item.querySelector('.option-settings').hidden = !choices;
                item.querySelectorAll('.option-settings input, .option-settings button').forEach((control) => control.disabled = !choices);
                item.querySelector('.multiple-settings').hidden = type !== 'multiple';
                item.querySelectorAll('.multiple-settings input').forEach((control) => control.disabled = type !== 'multiple');
                item.querySelector('.scale-settings').hidden = type !== 'scale';
                item.querySelectorAll('.scale-settings select').forEach((control) => control.disabled = type !== 'scale');
            });
        </script>
    @endif
@endsection