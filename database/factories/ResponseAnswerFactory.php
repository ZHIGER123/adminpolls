<?php

namespace Database\Factories;

use App\Models\Response;
use App\Models\ResponseAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResponseAnswer> */
class ResponseAnswerFactory extends Factory
{
    protected $model = ResponseAnswer::class;

    public function definition(): array
    {
        return [
            'response_id' => Response::factory(),
            'question_id' => null,
            'question_text_snapshot' => fake()->sentence(5),
            'question_type_snapshot' => 'text',
            'text_value' => fake()->sentence(),
            'scale_value' => null,
        ];
    }
}
