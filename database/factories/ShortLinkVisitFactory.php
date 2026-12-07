<?php

namespace Database\Factories;

use App\Models\ShortLink;
use App\Models\ShortLinkVisit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ShortLinkVisit> */
class ShortLinkVisitFactory extends Factory
{
    protected $model = ShortLinkVisit::class;

    public function definition(): array
    {
        return [
            'short_link_id' => ShortLink::factory(),
            'visitor_hash' => hash('sha256', Str::random(40)),
            'opened_at' => now(),
        ];
    }
}
