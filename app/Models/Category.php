<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['title'];

    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Category $category): void {
            $category->normalized_title = Str::lower(trim($category->title));
        });
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }
}
