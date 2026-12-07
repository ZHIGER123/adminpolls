<?php

namespace Database\Factories;

use App\Models\ResponseAnswer;
use App\Models\ResponseAnswerOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResponseAnswerOption> */
class ResponseAnswerOptionFactory extends Factory
{
    protected $model = ResponseAnswerOption::class;

    public function definition(): array
    {
        return [
            'response_answer_id' => ResponseAnswer::factory(),
            'poll_option_id' => null,
            'option_text_snapshot' => fake()->word(),
            'position_snapshot' => 1,
            'is_other' => false,
            'other_text' => null,
        ];
    }
}
