<?php

declare(strict_types=1);

namespace App\Orchid\Layouts\Event;

use App\Models\Category;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\DateTimer;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Relation;
use Orchid\Screen\Fields\Switcher;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Layouts\Rows;

class EventEditLayout extends Rows
{
    /**
     * The screen's layout elements.
     *
     * @return Field[]
     */
    public function fields(): array
    {
        return [
            Input::make('event.title')
                ->type('text')
                ->max(255)
                ->required()
                ->title('Название')
                ->placeholder('Например: Выставка «Россия»'),

            Input::make('event.slug')
                ->type('text')
                ->max(255)
                ->title('Slug')
                ->help('Если оставить пустым, будет сгенерирован из названия.'),

            TextArea::make('event.description')
                ->rows(6)
                ->required()
                ->title('Описание'),

            Input::make('event.venue')
                ->type('text')
                ->max(255)
                ->title('Место проведения')
                ->placeholder('Например: Павильон № 1 «Центральный»'),

            DateTimer::make('event.starts_at')
                ->title('Начало')
                ->enableTime()
                ->format('Y-m-d H:i')
                ->serverFormat('Y-m-d H:i')
                ->required(),

            DateTimer::make('event.ends_at')
                ->title('Окончание')
                ->enableTime()
                ->format('Y-m-d H:i')
                ->serverFormat('Y-m-d H:i')
                ->required(),

            Input::make('event.price_from')
                ->type('number')
                ->min(0)
                ->title('Цена от, ₽')
                ->help('Оставьте пустым, если событие бесплатное или цена не указана.'),

            Input::make('event.image_url')
                ->type('url')
                ->max(2048)
                ->title('Ссылка на изображение'),

            Relation::make('event.categories.')
                ->fromModel(Category::class, 'name')
                ->multiple()
                ->title('Категории')
                ->help('Можно выбрать несколько категорий.'),

            Switcher::make('event.is_published')
                ->title('Опубликовано')
                ->sendTrueOrFalse(),
        ];
    }
}
