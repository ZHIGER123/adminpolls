<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Models\Question;
use App\Services\PollManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['category', 'status', 'search', 'sort', 'direction']);
        $sort = in_array($filters['sort'] ?? null, ['created_at', 'responses_count'], true)
            ? $filters['sort']
            : 'created_at';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $polls = Poll::query()
            ->with('category')
            ->withCount('responses')
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when(in_array($request->input('status'), [Poll::STATUS_DRAFT, Poll::STATUS_PUBLISHED, Poll::STATUS_CLOSED], true), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('search'), fn ($query) => $query->where('title', 'like', '%'.$request->string('search')->toString().'%'))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(10)
            ->appends($filters);

        return view('admin.polls.index', [
            'polls' => $polls,
            'categories' => Category::query()->orderBy('title')->get(),
            'filters' => $filters,
        ]);
    }

    public function trash(): View
    {
        $polls = Poll::onlyTrashed()
            ->with('category')
            ->withCount('responses')
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('admin.polls.trash', compact('polls'));
    }

    public function show(Poll $poll): View
    {
        $poll->load(['category', 'questions.options']);

        return view('admin.polls.show', compact('poll'));
    }

    public function create(): View
    {
        $poll = new Poll;
        $question = [
            'type' => Question::TYPE_SINGLE,
            'text' => '',
            'is_required' => true,
            'allow_other' => false,
            'options' => [['text' => ''], ['text' => '']],
        ];

        return view('admin.polls.form', [
            'poll' => $poll,
            'categories' => Category::query()->orderBy('title')->get(),
            'questions' => [$question],
            'hasResponses' => false,
            'structureLocked' => false,
        ]);
    }

    public function store(PollRequest $request, PollManagementService $service): RedirectResponse
    {
        $poll = $service->create($request->validated());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос создан как черновик.');
    }

    public function edit(Poll $poll): View
    {
        $poll->load(['questions.options']);
        $hasResponses = $poll->responses()->exists();
        $questions = old('questions');

        if (! is_array($questions)) {
            $questions = $poll->questions->map(fn (Question $question): array => [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'is_required' => $question->is_required,
                'min_choices' => $question->min_choices,
                'max_choices' => $question->max_choices,
                'scale_max' => $question->scale_max,
                'allow_other' => $question->allow_other,
                'options' => $question->options->map(fn ($option): array => [
                    'id' => $option->id,
                    'text' => $option->text,
                ])->all(),
            ])->all();
        }

        return view('admin.polls.form', [
            'poll' => $poll,
            'categories' => Category::query()->orderBy('title')->get(),
            'questions' => $questions,
            'hasResponses' => $hasResponses,
            'structureLocked' => $poll->status !== Poll::STATUS_DRAFT,
        ]);
    }

    public function update(PollRequest $request, Poll $poll, PollManagementService $service): RedirectResponse
    {
        $service->update($poll, $request->validated());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос обновлён.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $poll->delete();

        return redirect()->route('admin.polls.index')->with('success', 'Опрос перемещён в удалённые.');
    }

    public function duplicate(Poll $poll, PollManagementService $service): RedirectResponse
    {
        $copy = $service->duplicate($poll);

        return redirect()->route('admin.polls.edit', $copy)->with('success', 'Создана копия опроса.');
    }

    public function status(Request $request, Poll $poll, PollManagementService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:published,closed'],
        ]);

        $service->transition($poll, $data['status']);

        return redirect()->route('admin.polls.index')->with('success', 'Статус опроса изменён.');
    }
}
