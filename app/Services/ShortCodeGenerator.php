<?php

namespace App\Services;

use App\Models\ShortLink;
use Illuminate\Database\QueryException;
use RuntimeException;

class ShortCodeGenerator
{
    /**
     * @param  array{poll_id: int, name: string, limit_count?: int|null, expires_at?: string|null}  $attributes
     */
    public function create(array $attributes): ShortLink
    {
        $attemptLimit = (int) config('polls.short_code.max_attempts', 5);

        for ($attempt = 0; $attempt < $attemptLimit; $attempt++) {
            $code = $this->generate();

            if (ShortLink::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            try {
                return ShortLink::create([
                    'poll_id' => $attributes['poll_id'],
                    'code' => $code,
                    'name' => $attributes['name'],
                    'limit_count' => $attributes['limit_count'] ?? null,
                    'expires_at' => $attributes['expires_at'] ?? null,
                    'is_active' => true,
                ]);
            } catch (QueryException $exception) {
                if (! $this->isCodeCollision($exception)) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Не удалось создать короткую ссылку после пяти попыток.');
    }

    public function generate(): string
    {
        $alphabet = (string) config('polls.short_code.alphabet');
        $length = (int) config('polls.short_code.length');

        if ($alphabet === '' || $length < 1) {
            throw new RuntimeException('Настройки генерации коротких ссылок некорректны.');
        }

        $lastIndex = strlen($alphabet) - 1;
        $code = '';

        for ($position = 0; $position < $length; $position++) {
            $code .= $alphabet[random_int(0, $lastIndex)];
        }

        return $code;
    }

    private function isCodeCollision(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? '');
        $message = mb_strtolower($exception->getMessage());

        return in_array($state, ['23000', '23505'], true)
            && str_contains($message, 'short_links')
            && str_contains($message, 'code');
    }
}
