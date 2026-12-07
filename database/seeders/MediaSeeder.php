<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Question;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $categoriesPath = base_path('media/categories.json');
        $pollsPath = base_path('media/polls.json');

        if (! is_file($categoriesPath) || ! is_file($pollsPath)) {
            throw new RuntimeException('The media seed files are missing. Restore media/categories.json and media/polls.json.');
        }

        $categoryIds = [];

        foreach ($this->readJson($categoriesPath) as $categoryData) {
            $title = trim((string) $categoryData['title']);
            $normalized = Str::lower($title);
            $category = Category::query()->where('normalized_title', $normalized)->first();
            $category ??= Category::create(['title' => $title]);
            $categoryIds[$normalized] = $category->id;
        }

        foreach ($this->readJson($pollsPath) as $data) {
            $categoryKey = Str::lower(trim((string) $data['category']));
            $categoryId = $categoryIds[$categoryKey] ?? null;

            if ($categoryId === null) {
                throw new RuntimeException("Unknown category [{$data['category']}] in media/polls.json.");
            }

            $poll = Poll::query()->firstOrNew([
                'category_id' => $categoryId,
                'title' => $data['title'],
            ]);
            $poll->fill([
                'description' => $data['description'],
                'status' => $data['status'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
            ])->save();

            foreach (array_values($data['questions']) as $index => $questionData) {
                $question = Question::query()->firstOrNew([
                    'poll_id' => $poll->id,
                    'position' => $index + 1,
                ]);
                $question->fill([
                    'type' => $questionData['type'],
                    'text' => $questionData['text'],
                    'is_required' => $questionData['required'] ?? true,
                    'min_choices' => $questionData['min_choices'] ?? null,
                    'max_choices' => $questionData['max_choices'] ?? null,
                    'scale_max' => $questionData['scale_max'] ?? null,
                    'allow_other' => $questionData['allow_other'] ?? false,
                ])->save();

                foreach (array_values($questionData['options'] ?? []) as $optionIndex => $text) {
                    $option = PollOption::query()->firstOrNew([
                        'question_id' => $question->id,
                        'position' => $optionIndex + 1,
                    ]);
                    $option->fill(['text' => $text])->save();
                }
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function readJson(string $path): array
    {
        $decoded = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException("Expected a JSON array in [{$path}].");
        }

        return $decoded;
    }
}
