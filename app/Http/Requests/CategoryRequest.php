<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-system') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('title') && is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }
    }

    public function rules(): array
    {
        return ['title' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('title')) {
                return;
            }

            $normalized = Str::lower(trim((string) $this->input('title')));
            $query = Category::query()->where('normalized_title', $normalized);
            $routeCategory = $this->route('category');

            if ($routeCategory instanceof Category) {
                $query->where('id', '!=', $routeCategory->getKey());
            }

            if ($query->exists()) {
                $validator->errors()->add('title', 'Категория с таким заголовком уже существует.');
            }
        }];
    }
}
