<?php

declare(strict_types=1);

namespace App\Orchid\Layouts\Category;

use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Layouts\Rows;

class CategoryEditLayout extends Rows
{
    /**
     * The screen's layout elements.
     *
     * @return Field[]
     */
    public function fields(): array
    {
        return [
            Input::make('category.name')
                ->type('text')
                ->max(255)
                ->required()
                ->title('Название')
                ->placeholder('Например: Выставки'),

            Input::make('category.slug')
                ->type('text')
                ->max(255)
                ->title('Slug')
                ->help('Если оставить пустым, будет сгенерирован из названия.'),

            TextArea::make('category.description')
                ->rows(4)
                ->title('Описание')
                ->placeholder('Короткое описание категории'),

            Input::make('category.sort_order')
                ->type('number')
                ->min(0)
                ->title('Порядок сортировки')
                ->help('Чем меньше значение, тем выше категория в списке.'),
        ];
    }
}
