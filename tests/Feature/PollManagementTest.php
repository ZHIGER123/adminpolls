<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Question;
use App\Models\Response;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_draft_with_questions_and_options(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.polls.store'), $this->payload($category))
            ->assertRedirect();

        $this->assertDatabaseCount('polls', 1);
        $poll = Poll::with('questions.options')->firstOrFail();
        $this->assertSame(Poll::STATUS_DRAFT, $poll->status);
        $this->assertSame('Планы на лето', $poll->title);
        $this->assertCount(2, $poll->questions);
        $this->assertCount(2, $poll->questions->first()->options);
        $this->assertSame('scale', $poll->questions->last()->type);
    }

    public function test_administrator_can_open_the_poll_editor_with_existing_questions(): void
    {
        $poll = Poll::factory()->create();
        $question = $this->singleQuestion($poll);

        $this->actingAs($this->admin())
            ->get(route('admin.polls.edit', $poll))
            ->assertOk()
            ->assertSee($poll->title)
            ->assertSee($question->text)
            ->assertSee('Ответ A');
    }

    public function test_invalid_nested_question_data_does_not_create_a_poll(): void
    {
        $category = Category::factory()->create();
        $payload = $this->payload($category);
        $payload['questions'][0]['options'][1]['text'] = $payload['questions'][0]['options'][0]['text'];

        $this->actingAs($this->admin())
            ->from(route('admin.polls.create'))
            ->post(route('admin.polls.store'), $payload)
            ->assertRedirect(route('admin.polls.create'))
            ->assertSessionHasErrors('questions.0.options.1.text');

        $this->assertDatabaseCount('polls', 0);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_analyst_can_view_polls_but_cannot_create_or_edit_them(): void
    {
        $poll = Poll::factory()->create();
        $analyst = User::factory()->create(['role' => User::ROLE_ANALYST]);

        $this->actingAs($analyst)
            ->get(route('admin.polls.index'))
            ->assertOk()
            ->assertSee($poll->title);

        $this->get(route('admin.polls.show', $poll))->assertOk();
        $this->get(route('admin.polls.create'))->assertForbidden();
        $this->post(route('admin.polls.store'), $this->payload($poll->category))->assertForbidden();
        $this->get(route('admin.polls.edit', $poll))->assertForbidden();
    }

    public function test_analyst_cannot_change_poll_status_with_a_direct_request(): void
    {
        $poll = Poll::factory()->create();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ANALYST]))
            ->post(route('admin.polls.status', $poll), ['status' => 'published'])
            ->assertForbidden();

        $this->assertSame(Poll::STATUS_DRAFT, $poll->fresh()->status);
    }

    public function test_admin_can_change_the_structure_of_a_draft(): void
    {
        $poll = Poll::factory()->create();
        $question = $poll->questions()->create([
            'type' => 'text',
            'text' => 'Начальный вопрос',
            'is_required' => true,
            'position' => 1,
        ]);
        $payload = $this->payload($poll->category);
        $payload['title'] = $poll->title;

        $this->actingAs($this->admin())
            ->put(route('admin.polls.update', $poll), $payload)
            ->assertRedirect(route('admin.polls.edit', $poll));

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
        $this->assertDatabaseCount('questions', 2);
    }

    public function test_published_poll_rejects_new_questions_even_when_posted_directly(): void
    {
        $poll = Poll::factory()->create(['status' => Poll::STATUS_PUBLISHED]);
        $question = $this->singleQuestion($poll);
        $payload = $this->updatePayload($poll, [$question]);
        $payload['questions'][] = [
            'type' => 'text',
            'text' => 'Новый вопрос',
            'is_required' => 1,
            'allow_other' => 0,
            'options' => [],
        ];

        $this->actingAs($this->admin())
            ->from(route('admin.polls.edit', $poll))
            ->put(route('admin.polls.update', $poll), $payload)
            ->assertRedirect(route('admin.polls.edit', $poll))
            ->assertSessionHasErrors('questions');

        $this->assertDatabaseCount('questions', 1);
    }

    public function test_published_poll_rejects_type_and_parameter_changes(): void
    {
        $poll = Poll::factory()->create(['status' => Poll::STATUS_PUBLISHED]);
        $question = $this->singleQuestion($poll);
        $payload = $this->updatePayload($poll, [$question]);
        $payload['questions'][0]['type'] = 'multiple';
        $payload['questions'][0]['min_choices'] = 1;
        $payload['questions'][0]['max_choices'] = 2;

        $this->actingAs($this->admin())
            ->from(route('admin.polls.edit', $poll))
            ->put(route('admin.polls.update', $poll), $payload)
            ->assertRedirect(route('admin.polls.edit', $poll))
            ->assertSessionHasErrors('questions.0');

        $this->assertSame('single', $question->fresh()->type);
    }

    public function test_draft_questions_and_options_can_be_reordered_without_unique_position_conflicts(): void
    {
        $poll = Poll::factory()->create();
        $first = $this->singleQuestion($poll);
        $second = $poll->questions()->create([
            'type' => 'text',
            'text' => 'Свободный вопрос',
            'is_required' => true,
            'position' => 2,
        ]);
        $payload = $this->updatePayload($poll, [$first, $second]);
        $payload['questions'] = array_reverse($payload['questions']);
        $payload['questions'][1]['options'] = array_reverse($payload['questions'][1]['options']);

        $this->actingAs($this->admin())
            ->put(route('admin.polls.update', $poll), $payload)
            ->assertRedirect(route('admin.polls.edit', $poll));

        $this->assertSame(1, $second->fresh()->position);
        $this->assertSame(2, $first->fresh()->position);
        $this->assertSame('Ответ B', $first->fresh()->options()->where('position', 1)->value('text'));
        $this->assertSame('Ответ A', $first->fresh()->options()->where('position', 2)->value('text'));
    }

    public function test_live_poll_with_responses_allows_text_edits_but_preserves_answer_snapshots(): void
    {
        $poll = Poll::factory()->create(['status' => Poll::STATUS_PUBLISHED]);
        $question = $this->singleQuestion($poll);
        $response = Response::factory()->for($poll)->create();
        ResponseAnswer::factory()->for($response)->create([
            'question_id' => $question->id,
            'question_text_snapshot' => $question->text,
            'question_type_snapshot' => $question->type,
        ]);

        $payload = $this->updatePayload($poll, [$question]);
        $payload['title'] = 'Обновлённый заголовок';
        $payload['questions'][0]['text'] = 'Изменённый вопрос';
        $payload['questions'][0]['options'][0]['text'] = 'Обновлённый вариант A';

        $this->actingAs($this->admin())
            ->put(route('admin.polls.update', $poll), $payload)
            ->assertRedirect(route('admin.polls.edit', $poll));

        $this->assertSame('Обновлённый заголовок', $poll->fresh()->title);
        $this->assertSame('Изменённый вопрос', $question->fresh()->text);
        $this->assertDatabaseHas('response_answers', [
            'response_id' => $response->id,
            'question_text_snapshot' => 'Выберите ответ',
        ]);
    }

    public function test_copy_creates_a_new_draft_with_unique_copy_title_and_without_responses_or_links(): void
    {
        $poll = Poll::factory()->create(['title' => 'Опрос']);
        $question = $this->singleQuestion($poll);
        Poll::factory()->create(['title' => 'Опрос (копия)']);
        Response::factory()->for($poll)->create();
        ShortLink::factory()->for($poll)->create();

        $this->actingAs($this->admin())
            ->post(route('admin.polls.duplicate', $poll))
            ->assertRedirect();

        $copy = Poll::where('title', 'Опрос (копия 2)')->with('questions.options')->firstOrFail();
        $this->assertSame(Poll::STATUS_DRAFT, $copy->status);
        $this->assertCount(1, $copy->questions);
        $this->assertCount(2, $copy->questions->first()->options);
        $this->assertSame(0, $copy->responses()->count());
        $this->assertSame(0, $copy->shortLinks()->count());
        $this->assertNotSame($question->id, $copy->questions->first()->id);
    }

    public function test_poll_filters_remain_in_pagination_query_string(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create(['title' => 'Нужный опрос', 'status' => Poll::STATUS_DRAFT]);
        Poll::factory()->create(['title' => 'Другой', 'status' => Poll::STATUS_PUBLISHED]);

        $this->actingAs($this->admin())
            ->get(route('admin.polls.index', ['category' => $category->id, 'status' => 'draft', 'search' => 'Нужный']))
            ->assertOk()
            ->assertSee('Нужный опрос')
            ->assertDontSee('Другой');
    }

    public function test_invalid_empty_poll_cannot_be_published(): void
    {
        $poll = Poll::factory()->create();

        $this->actingAs($this->admin())
            ->from(route('admin.polls.index'))
            ->post(route('admin.polls.status', $poll), ['status' => 'published'])
            ->assertRedirect(route('admin.polls.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(Poll::STATUS_DRAFT, $poll->fresh()->status);
    }

    public function test_valid_poll_can_be_published_then_closed(): void
    {
        $poll = Poll::factory()->create();
        $this->singleQuestion($poll);

        $this->actingAs($this->admin())
            ->post(route('admin.polls.status', $poll), ['status' => 'published'])
            ->assertRedirect(route('admin.polls.index'));
        $this->assertSame(Poll::STATUS_PUBLISHED, $poll->fresh()->status);

        $this->post(route('admin.polls.status', $poll), ['status' => 'closed'])
            ->assertRedirect(route('admin.polls.index'));
        $this->assertSame(Poll::STATUS_CLOSED, $poll->fresh()->status);
    }

    public function test_soft_deleted_polls_are_visible_in_read_only_trash(): void
    {
        $poll = Poll::factory()->create();
        $poll->delete();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ANALYST]))
            ->get(route('admin.polls.trash'))
            ->assertOk()
            ->assertSee($poll->title)
            ->assertDontSee('Восстановить');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'title' => 'Планы на лето',
            'description' => 'Короткое описание опроса.',
            'starts_at' => null,
            'ends_at' => null,
            'questions' => [
                [
                    'type' => 'single',
                    'text' => 'Какой вариант выберете?',
                    'is_required' => 1,
                    'allow_other' => 0,
                    'options' => [
                        ['text' => 'Первый'],
                        ['text' => 'Второй'],
                    ],
                ],
                [
                    'type' => 'scale',
                    'text' => 'Оцените идею',
                    'is_required' => 0,
                    'allow_other' => 0,
                    'scale_max' => 5,
                    'options' => [],
                ],
            ],
        ];
    }

    private function singleQuestion(Poll $poll): Question
    {
        $question = $poll->questions()->create([
            'type' => 'single',
            'text' => 'Выберите ответ',
            'is_required' => true,
            'position' => 1,
            'allow_other' => false,
        ]);
        $question->options()->createMany([
            ['text' => 'Ответ A', 'position' => 1],
            ['text' => 'Ответ B', 'position' => 2],
        ]);

        return $question->load('options');
    }

    /**
     * @param  array<int, Question>  $questions
     * @return array<string, mixed>
     */
    private function updatePayload(Poll $poll, array $questions): array
    {
        return [
            'category_id' => $poll->category_id,
            'title' => $poll->title,
            'description' => $poll->description,
            'starts_at' => null,
            'ends_at' => null,
            'questions' => array_map(fn (Question $question): array => [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'is_required' => (int) $question->is_required,
                'allow_other' => (int) $question->allow_other,
                'min_choices' => $question->min_choices,
                'max_choices' => $question->max_choices,
                'scale_max' => $question->scale_max,
                'options' => $question->options->map(fn (PollOption $option): array => [
                    'id' => $option->id,
                    'text' => $option->text,
                ])->all(),
            ], $questions),
        ];
    }
}
