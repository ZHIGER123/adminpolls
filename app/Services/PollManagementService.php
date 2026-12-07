<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Question;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollManagementService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data): Poll {
            $poll = Poll::create([
                'category_id' => $data['category_id'],
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => $this->date($data['starts_at'] ?? null),
                'ends_at' => $this->date($data['ends_at'] ?? null),
            ]);

            foreach (array_values($data['questions']) as $index => $questionData) {
                $this->createQuestion($poll, $questionData, $index + 1);
            }

            return $poll;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Poll $poll, array $data): Poll
    {
        return DB::transaction(function () use ($poll, $data): Poll {
            $poll = Poll::query()->whereKey($poll->getKey())->lockForUpdate()->firstOrFail();
            $poll->load(['questions.options']);
            $hasResponses = $poll->responses()->exists();

            $this->assertEditAllowed($poll, $data, $hasResponses);

            $poll->fill([
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'category_id' => $data['category_id'],
                'starts_at' => $this->date($data['starts_at'] ?? null),
                'ends_at' => $this->date($data['ends_at'] ?? null),
            ])->save();

            // Move existing positions out of the way before applying a reordered list.
            foreach ($poll->questions as $question) {
                $question->update(['position' => $question->position + 1_000_000]);
            }

            $submittedQuestionIds = [];
            foreach (array_values($data['questions']) as $index => $questionData) {
                $question = $this->syncQuestion($poll, $questionData, $index + 1);
                $submittedQuestionIds[] = $question->id;
            }

            if ($poll->status === Poll::STATUS_DRAFT) {
                $poll->questions()->whereNotIn('id', $submittedQuestionIds)->delete();
            }

            return $poll->fresh(['questions.options']);
        });
    }

    public function duplicate(Poll $source): Poll
    {
        return DB::transaction(function () use ($source): Poll {
            $source = Poll::withTrashed()->with(['questions.options'])->lockForUpdate()->findOrFail($source->id);
            $base = $source->title.' (копия)';
            $title = $base;
            $copyNumber = 2;

            while (Poll::withTrashed()->where('title', $title)->exists()) {
                $title = $source->title.' (копия '.$copyNumber.')';
                $copyNumber++;
            }

            $copy = Poll::create([
                'category_id' => $source->category_id,
                'title' => $title,
                'description' => $source->description,
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => $source->starts_at,
                'ends_at' => $source->ends_at,
            ]);

            foreach ($source->questions as $question) {
                $newQuestion = $copy->questions()->create([
                    'type' => $question->type,
                    'text' => $question->text,
                    'is_required' => $question->is_required,
                    'position' => $question->position,
                    'min_choices' => $question->min_choices,
                    'max_choices' => $question->max_choices,
                    'scale_max' => $question->scale_max,
                    'allow_other' => $question->allow_other,
                ]);

                foreach ($question->options as $option) {
                    $newQuestion->options()->create([
                        'text' => $option->text,
                        'position' => $option->position,
                    ]);
                }
            }

            return $copy->load(['questions.options']);
        });
    }

    public function transition(Poll $poll, string $target): Poll
    {
        return DB::transaction(function () use ($poll, $target): Poll {
            $poll = Poll::query()->whereKey($poll->getKey())->lockForUpdate()->with('questions.options')->firstOrFail();

            if ($target === Poll::STATUS_CLOSED && $poll->status === Poll::STATUS_PUBLISHED) {
                $poll->update(['status' => Poll::STATUS_CLOSED]);

                return $poll->fresh();
            }

            if ($target !== Poll::STATUS_PUBLISHED || ! in_array($poll->status, [Poll::STATUS_DRAFT, Poll::STATUS_CLOSED], true)) {
                throw ValidationException::withMessages(['status' => 'Недопустимый переход статуса опроса.']);
            }

            if ($poll->status === Poll::STATUS_CLOSED && $poll->ends_at?->isPast()) {
                throw ValidationException::withMessages(['status' => 'Нельзя повторно опубликовать опрос после даты окончания.']);
            }

            if ($poll->questions->isEmpty()) {
                throw ValidationException::withMessages(['status' => 'Для публикации добавьте хотя бы один вопрос.']);
            }

            foreach ($poll->questions as $question) {
                if (! $this->questionIsPublishable($question)) {
                    throw ValidationException::withMessages([
                        'status' => "Вопрос «{$question->text}» не соответствует правилам типа {$question->type}.",
                    ]);
                }
            }

            $poll->update(['status' => Poll::STATUS_PUBLISHED]);

            return $poll->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertEditAllowed(Poll $poll, array $data, bool $hasResponses): void
    {
        if ($poll->status === Poll::STATUS_DRAFT) {
            $seenQuestionIds = [];
            foreach ($data['questions'] as $questionData) {
                $questionId = $questionData['id'] ?? null;
                if ($questionId && ! $poll->questions->contains('id', (int) $questionId)) {
                    throw ValidationException::withMessages(['questions' => 'Вопрос не принадлежит этому опросу.']);
                }
                if ($questionId && in_array((int) $questionId, $seenQuestionIds, true)) {
                    throw ValidationException::withMessages(['questions' => 'Один и тот же вопрос передан несколько раз.']);
                }
                if ($questionId) {
                    $seenQuestionIds[] = (int) $questionId;
                }

                if ($questionId) {
                    $question = $poll->questions->firstWhere('id', (int) $questionId);
                    $this->assertOptionIdsBelong($question, $questionData['options'] ?? []);
                } elseif (collect($questionData['options'] ?? [])->contains(fn (array $option): bool => ! empty($option['id']))) {
                    throw ValidationException::withMessages(['questions' => 'Нельзя передать варианты для неизвестного вопроса.']);
                }
            }

            return;
        }

        $existingQuestionIds = $poll->questions->pluck('id')->sort()->values()->all();
        $incomingQuestionIds = collect($data['questions'])->pluck('id')->filter()->map(fn ($id): int => (int) $id)->sort()->values()->all();

        if (count($data['questions']) !== count($existingQuestionIds) || $existingQuestionIds !== $incomingQuestionIds) {
            throw ValidationException::withMessages(['questions' => 'В опубликованном опросе нельзя добавлять или удалять вопросы.']);
        }

        foreach ($data['questions'] as $index => $questionData) {
            $question = $poll->questions->firstWhere('id', (int) $questionData['id']);
            if (! $question) {
                throw ValidationException::withMessages(["questions.{$index}.id" => 'Вопрос не принадлежит этому опросу.']);
            }

            $this->assertOptionIdsBelong($question, $questionData['options'] ?? []);
            $existingOptionIds = $question->options->pluck('id')->sort()->values()->all();
            $incomingOptionIds = collect($questionData['options'] ?? [])->pluck('id')->filter()->map(fn ($id): int => (int) $id)->sort()->values()->all();

            if ($existingOptionIds !== $incomingOptionIds) {
                throw ValidationException::withMessages(["questions.{$index}.options" => 'В опубликованном опросе нельзя добавлять или удалять варианты.']);
            }

            $typeParametersChanged = $question->type !== $questionData['type']
                || (bool) $question->is_required !== (bool) $questionData['is_required']
                || (bool) $question->allow_other !== (bool) $questionData['allow_other']
                || $this->nullableInteger($question->min_choices) !== $this->nullableInteger($questionData['min_choices'] ?? null)
                || $this->nullableInteger($question->max_choices) !== $this->nullableInteger($questionData['max_choices'] ?? null)
                || $this->nullableInteger($question->scale_max) !== $this->nullableInteger($questionData['scale_max'] ?? null);

            if ($typeParametersChanged) {
                throw ValidationException::withMessages(["questions.{$index}" => 'Тип, обязательность и параметры вопроса нельзя менять после публикации.']);
            }

            if ($hasResponses && (int) $question->position !== $index + 1) {
                throw ValidationException::withMessages(["questions.{$index}" => 'Порядок вопросов нельзя менять после получения ответов.']);
            }

            if ($hasResponses && ((int) $data['category_id'] !== (int) $poll->category_id)) {
                throw ValidationException::withMessages(['category_id' => 'Категорию нельзя менять после получения ответов.']);
            }

            if ($hasResponses) {
                foreach ($questionData['options'] ?? [] as $optionIndex => $optionData) {
                    $option = $question->options->firstWhere('id', (int) $optionData['id']);
                    if ($option && (int) $option->position !== $optionIndex + 1) {
                        throw ValidationException::withMessages(["questions.{$index}.options.{$optionIndex}" => 'Порядок вариантов нельзя менять после получения ответов.']);
                    }
                }
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function assertOptionIdsBelong(Question $question, array $options): void
    {
        $allowedIds = $question->options->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $seen = [];

        foreach ($options as $option) {
            $optionId = $option['id'] ?? null;
            if (! $optionId) {
                continue;
            }

            $optionId = (int) $optionId;
            if (! in_array($optionId, $allowedIds, true) || in_array($optionId, $seen, true)) {
                throw ValidationException::withMessages(['questions' => 'Вариант ответа не принадлежит указанному вопросу.']);
            }
            $seen[] = $optionId;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncQuestion(Poll $poll, array $data, int $position): Question
    {
        $question = isset($data['id'])
            ? $poll->questions()->whereKey($data['id'])->firstOrFail()
            : new Question(['poll_id' => $poll->id]);

        foreach ($question->options as $option) {
            $option->update(['position' => $option->position + 1_000_000]);
        }

        $question->fill([
            'type' => $data['type'],
            'text' => trim($data['text']),
            'is_required' => (bool) $data['is_required'],
            'position' => $position,
            'min_choices' => $data['type'] === 'multiple' ? (int) $data['min_choices'] : null,
            'max_choices' => $data['type'] === 'multiple' ? (int) $data['max_choices'] : null,
            'scale_max' => $data['type'] === 'scale' ? (int) $data['scale_max'] : null,
            'allow_other' => in_array($data['type'], ['single', 'multiple'], true) && (bool) $data['allow_other'],
        ])->save();

        $submittedOptionIds = [];
        foreach (array_values($data['options'] ?? []) as $optionIndex => $optionData) {
            $option = isset($optionData['id'])
                ? $question->options()->whereKey($optionData['id'])->firstOrFail()
                : new PollOption(['question_id' => $question->id]);
            $option->fill([
                'text' => trim($optionData['text']),
                'position' => $optionIndex + 1,
            ])->save();
            $submittedOptionIds[] = $option->id;
        }

        if ($poll->status === Poll::STATUS_DRAFT) {
            $question->options()->whereNotIn('id', $submittedOptionIds)->delete();
        }

        return $question;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createQuestion(Poll $poll, array $data, int $position): Question
    {
        return $this->syncQuestion($poll, $data, $position);
    }

    private function questionIsPublishable(Question $question): bool
    {
        $count = $question->options->count();

        return match ($question->type) {
            Question::TYPE_SINGLE => $count >= ($question->allow_other ? 1 : 2) && $count + (int) $question->allow_other <= 6,
            Question::TYPE_MULTIPLE => $count >= ($question->allow_other ? 1 : 2)
                && $count + (int) $question->allow_other <= 6
                && $question->min_choices >= 1
                && $question->min_choices <= $question->max_choices
                && $question->max_choices <= $count + (int) $question->allow_other,
            Question::TYPE_SCALE => in_array($question->scale_max, [5, 10], true) && $count === 0,
            Question::TYPE_TEXT => $count === 0,
            default => false,
        };
    }

    private function date(?string $value): ?Carbon
    {
        return $value
            ? Carbon::parse($value, config('polls.timezone'))->utc()
            : null;
    }

    private function nullableInteger(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
