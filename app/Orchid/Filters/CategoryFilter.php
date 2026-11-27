<?php

declare(strict_types=1);

namespace App\Orchid\Filters;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Select;

class CategoryFilter extends Filter
{
    /**
     * The displayable name of the filter.
     */
    public function name(): string
    {
        return 'Категория';
    }

    /**
     * The array of matched parameters.
     *
     * @return array<int, string>
     */
    public function parameters(): array
    {
        return ['category'];
    }

    /**
     * Apply to a given Eloquent query builder.
     */
    public function run(Builder $builder): Builder
    {
        return $builder->whereHas('categories', function (Builder $query): void {
            $query->where('slug', $this->request->get('category'));
        });
    }

    /**
     * Get the display fields.
     *
     * @return array<int, mixed>
     */
    public function display(): array
    {
        return [
            Select::make('category')
                ->fromModel(Category::class, 'name', 'slug')
                ->empty('Все категории')
                ->value($this->request->get('category'))
                ->title('Категория'),
        ];
    }

    /**
     * Value to be displayed.
     */
    public function value(): string
    {
        return $this->name().': '.(Category::where('slug', $this->request->get('category'))->value('name') ?? '—');
    }
}
