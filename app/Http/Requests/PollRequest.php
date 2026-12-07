<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class PollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }

        $questions = $this->input('questions', []);

        if (! is_array($questions)) {
            return;
        }

        foreach ($questions as $index => $question) {
            if (! is_array($question)) {
                continue;
            }

            $question['is_required'] = filter_var($question['is_required'] ?? true, FILTER_VALIDATE_BOOL);
            $question['allow_other'] = filter_var($question['allow_other'] ?? false, FILTER_VALIDATE_BOOL);
            if (is_string($question['text'] ?? null)) {
                $question['text'] = trim($question['text']);
            }
            $question['options'] = is_array($question['options'] ?? null) ? $question['options'] : [];
            foreach ($question['options'] as $optionIndex => $option) {
                if (is_array($option) && is_string($option['text'] ?? null)) {
                    $question['options'][$optionIndex]['text'] = trim($option['text']);
                }
            }
            $questions[$index] = $question;
        }

        $this->merge(['questions' => $questions]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['required', 'array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', 'in:single,multiple,scale,text'],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['required', 'boolean'],
            'questions.*.allow_other' => ['required', 'boolean'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.scale_max' => ['nullable', 'integer', 'in:5,10'],
            'questions.*.options' => ['array'],
            'questions.*.options.*' => ['required', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $start = $this->input('starts_at');
            $end = $this->input('ends_at');

            if ($start && $end && strtotime($end) <= strtotime($start)) {
                $validator->errors()->add('ends_at', 'Окончание должно быть позже начала.');
            }

            foreach ($this->input('questions', []) as $index => $question) {
                if (! is_array($question) || ! in_array($question['type'] ?? null, ['single', 'multiple', 'scale', 'text'], true)) {
                    continue;
                }

                $type = $question['type'];
                $options = $question['options'] ?? [];
                $allowOther = (bool) ($question['allow_other'] ?? false);
                $optionCount = is_array($options) ? count($options) : 0;
                $allChoices = $optionCount + ($allowOther ? 1 : 0);

                if (in_array($type, ['single', 'multiple'], true)) {
                    $minimumOptions = $allowOther ? 1 : 2;
                    $maximumOptions = $allowOther ? 5 : 6;

                    if ($optionCount < $minimumOptions || $optionCount > $maximumOptions) {
                        $validator->errors()->add(
                            "questions.{$index}.options",
                            $allowOther
                                ? 'Добавьте от 1 до 5 обычных вариантов (вариант «Другое» считается отдельно).'
                                : 'Добавьте от 2 до 6 вариантов ответа.'
                        );
                    }

                    $normalized = [];
                    foreach ($options as $optionIndex => $option) {
                        $text = trim((string) ($option['text'] ?? ''));
                        $key = Str::lower($text);
                        if ($key !== '' && in_array($key, $normalized, true)) {
                            $validator->errors()->add(
                                "questions.{$index}.options.{$optionIndex}.text",
                                'Варианты ответа должны быть уникальны без учёта регистра.'
                            );
                        }
                        $normalized[] = $key;
                    }

                    if ($type === 'multiple') {
                        $min = filter_var($question['min_choices'] ?? null, FILTER_VALIDATE_INT);
                        $max = filter_var($question['max_choices'] ?? null, FILTER_VALIDATE_INT);

                        if ($min === false || $max === false || $min < 1 || $min > $max || $max > $allChoices) {
                            $validator->errors()->add(
                                "questions.{$index}.min_choices",
                                'Укажите диапазон выбора: 1 ≤ минимум ≤ максимум ≤ число вариантов.'
                            );
                        }
                    } elseif (($question['min_choices'] ?? null) !== null || ($question['max_choices'] ?? null) !== null) {
                        $validator->errors()->add("questions.{$index}.min_choices", 'Параметры количества выбора доступны только для multiple.');
                    }

                    if (($question['scale_max'] ?? null) !== null) {
                        $validator->errors()->add("questions.{$index}.scale_max", 'Параметр шкалы доступен только для scale.');
                    }
                } else {
                    if ($optionCount > 0) {
                        $validator->errors()->add("questions.{$index}.options", 'Для этого типа вопроса варианты ответа не задаются.');
                    }
                    if ($allowOther) {
                        $validator->errors()->add("questions.{$index}.allow_other", 'Вариант «Другое» доступен только для single и multiple.');
                    }
                    if (($question['min_choices'] ?? null) !== null || ($question['max_choices'] ?? null) !== null) {
                        $validator->errors()->add("questions.{$index}.min_choices", 'Параметры выбора доступны только для multiple.');
                    }

                    if ($type === 'scale') {
                        if (! in_array((int) ($question['scale_max'] ?? 0), [5, 10], true)) {
                            $validator->errors()->add("questions.{$index}.scale_max", 'Шкала должна иметь значение 5 или 10.');
                        }
                    } elseif (($question['scale_max'] ?? null) !== null) {
                        $validator->errors()->add("questions.{$index}.scale_max", 'Параметр шкалы доступен только для scale.');
                    }
                }
            }
        });
    }
}
