<?php

namespace Database\Factories;

use App\Models\Poll;
use App\Models\Response;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Response> */
class ResponseFactory extends Factory
{
    protected $model = Response::class;

    public function definition(): array
    {
        $startedAt = now()->subMinutes(3);

        return [
            'poll_id' => Poll::factory(),
            'short_link_id' => null,
            'short_link_code_snapshot' => fake()->numerify('##########'),
            'short_link_name_snapshot' => fake()->words(2, true),
            'visitor_hash' => hash('sha256', Str::random(40)),
            'form_token_hash' => hash('sha256', Str::random(40)),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'started_at' => $startedAt,
            'submitted_at' => $startedAt->copy()->addSeconds(30),
            'duration_seconds' => 30,
            'is_suspicious' => false,
            'is_excluded' => false,
        ];
    }
}
