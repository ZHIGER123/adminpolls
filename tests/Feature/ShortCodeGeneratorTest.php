<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ShortCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_three_generates_a_ten_digit_code(): void
    {
        $code = app(ShortCodeGenerator::class)->generate();

        $this->assertMatchesRegularExpression('/\A[0-9]{10}\z/', $code);
    }

    public function test_generator_retries_when_a_code_is_already_used(): void
    {
        $poll = Poll::factory()->create();
        ShortLink::factory()->for($poll)->create(['code' => '0000000001']);
        $generator = new class extends ShortCodeGenerator
        {
            /** @var list<string> */
            public array $codes = ['0000000001', '0000000002'];

            public function generate(): string
            {
                return array_shift($this->codes);
            }
        };

        $link = $generator->create(['poll_id' => $poll->id, 'name' => 'Тестовая ссылка']);

        $this->assertSame('0000000002', $link->code);
        $this->assertDatabaseCount('short_links', 2);
    }

    public function test_deleted_link_code_is_never_reused(): void
    {
        $poll = Poll::factory()->create();
        ShortLink::factory()->for($poll)->create(['code' => '0000000001'])->delete();
        $generator = new class extends ShortCodeGenerator
        {
            /** @var list<string> */
            public array $codes = ['0000000001', '0000000002'];

            public function generate(): string
            {
                return array_shift($this->codes);
            }
        };

        $link = $generator->create(['poll_id' => $poll->id, 'name' => 'Новая ссылка']);

        $this->assertSame('0000000002', $link->code);
        $this->assertSame(1, ShortLink::withTrashed()->where('code', '0000000001')->count());
    }

    public function test_generator_fails_after_five_collisions(): void
    {
        $poll = Poll::factory()->create();
        ShortLink::factory()->for($poll)->create(['code' => '0000000001']);
        $generator = new class extends ShortCodeGenerator
        {
            public int $calls = 0;

            public function generate(): string
            {
                $this->calls++;

                return '0000000001';
            }
        };

        try {
            $generator->create(['poll_id' => $poll->id, 'name' => 'Тест']);
            $this->fail('The generator should stop after five collisions.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Не удалось создать короткую ссылку после пяти попыток.', $exception->getMessage());
            $this->assertSame(5, $generator->calls);
        }
    }
}
