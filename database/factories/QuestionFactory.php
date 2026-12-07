<?php

namespace Database\Factories;

use App\Models\Poll;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Question> */
class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'type' => Question::TYPE_TEXT,
            'text' => fake()->sentence(5),
            'is_required' => true,
            'position' => 1,
            'min_choices' => null,
            'max_choices' => null,
            'scale_max' => null,
            'allow_other' => false,
        ];
    }
}
