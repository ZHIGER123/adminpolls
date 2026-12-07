<?php

namespace Database\Factories;

use App\Models\PollOption;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PollOption> */
class PollOptionFactory extends Factory
{
    protected $model = PollOption::class;

    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'text' => fake()->unique()->word(),
            'position' => 1,
        ];
    }
}
