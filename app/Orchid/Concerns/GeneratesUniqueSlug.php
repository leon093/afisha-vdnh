<?php

declare(strict_types=1);

namespace App\Orchid\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait GeneratesUniqueSlug
{
    /**
     * Build a unique slug for the given model class.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function uniqueSlug(string $modelClass, string $source, ?Model $ignore = null): string
    {
        $slug = Str::slug($source);
        $slug = $slug !== '' ? $slug : Str::lower(Str::random(8));
        $base = $slug;
        $suffix = 2;

        while ($modelClass::query()
            ->where('slug', $slug)
            ->when($ignore?->exists, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
