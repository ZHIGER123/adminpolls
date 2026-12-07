<?php

namespace Database\Factories;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShortLink> */
class ShortLinkFactory extends Factory
{
    protected $model = ShortLink::class;

    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'code' => fake()->unique()->numerify('##########'),
            'name' => fake()->words(2, true),
            'limit_count' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }
}
