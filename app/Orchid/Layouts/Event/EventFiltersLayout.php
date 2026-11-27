<?php

declare(strict_types=1);

namespace App\Orchid\Layouts\Event;

use App\Orchid\Filters\CategoryFilter;
use Orchid\Filters\Filter;
use Orchid\Screen\Layouts\Selection;

class EventFiltersLayout extends Selection
{
    /**
     * @return array<int, string|Filter>
     */
    public function filters(): array
    {
        return [
            CategoryFilter::class,
        ];
    }
}
