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
        $base = Str::slug($source);
        $base = $base !== '' ? $base : Str::lower(Str::random(8));

        $query = $modelClass::query()->where(function ($query) use ($base): void {
            $query->where('slug', $base)
                ->orWhere('slug', 'like', $base.'-%');
        });

        if ($ignore?->exists) {
            $query->whereKeyNot($ignore->getKey());
        }

        $taken = $query->pluck('slug')->all();

        $slug = $base;
        $suffix = 2;

        while (in_array($slug, $taken, true)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
