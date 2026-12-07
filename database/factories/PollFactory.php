<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Poll> */
class PollFactory extends Factory
{
    protected $model = Poll::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => Poll::STATUS_DRAFT,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }
}
