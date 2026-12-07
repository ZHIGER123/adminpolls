<?php

namespace Database\Factories;

use App\Models\ApiToken;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ApiToken> */
class ApiTokenFactory extends Factory
{
    protected $model = ApiToken::class;

    public function definition(): array
    {
        return [
            'created_by' => null,
            'name' => fake()->words(2, true),
            'token_hash' => hash('sha256', Str::random(48)),
            'last_used_at' => null,
            'revoked_at' => null,
        ];
    }
}
