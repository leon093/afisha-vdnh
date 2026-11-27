<?php

declare(strict_types=1);

namespace App\Orchid\Filters;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Select;

class CategoryFilter extends Filter
{
    /**
     * @var Collection<int, Category>|null
     */
    private ?Collection $categories = null;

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
            $query->where('categories.slug', $this->request->get('category'));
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
                ->options($this->categories()->pluck('name', 'slug')->all())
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
        $name = $this->categories()
            ->firstWhere('slug', $this->request->get('category'))?->name;

        return $this->name().': '.($name ?? '—');
    }

    /**
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return $this->categories ??= Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }
}
