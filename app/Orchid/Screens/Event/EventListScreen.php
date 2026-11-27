<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Event;

use App\Models\Event;
use App\Orchid\Layouts\Event\EventFiltersLayout;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class EventListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'events' => Event::query()
                ->with('categories')
                ->filters(EventFiltersLayout::class)
                ->defaultSort('starts_at', 'desc')
                ->paginate(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'События афиши';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Все события ВДНХ: публикация, категории и даты проведения.';
    }

    public function permission(): ?iterable
    {
        return [
            'platform.afisha.events',
        ];
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            Link::make('Добавить событие')
                ->icon('bs.plus-circle')
                ->route('platform.afisha.events.create'),
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return string[]|\Orchid\Screen\Layout[]
     */
    public function layout(): iterable
    {
        return [
            EventFiltersLayout::class,

            Layout::table('events', [
                TD::make('id', 'ID')
                    ->width('70')
                    ->sort(),

                TD::make('title', 'Название')
                    ->cantHide()
                    ->filter(Input::make())
                    ->sort()
                    ->render(fn (Event $event) => Link::make($event->title)
                        ->route('platform.afisha.events.edit', $event)),

                TD::make('categories', 'Категории')
                    ->render(fn (Event $event) => $event->categories->pluck('name')->implode(', ')),

                TD::make('starts_at', 'Начало')
                    ->usingComponent(DateTimeSplit::class)
                    ->sort(),

                TD::make('ends_at', 'Окончание')
                    ->usingComponent(DateTimeSplit::class)
                    ->sort(),

                TD::make('price_from', 'Цена от')
                    ->width('110')
                    ->align(TD::ALIGN_RIGHT)
                    ->render(fn (Event $event) => $event->price_from === null
                        ? '—'
                        : number_format($event->price_from, 0, ',', ' ').' ₽'),

                TD::make('is_published', 'Опубликовано')
                    ->width('130')
                    ->align(TD::ALIGN_CENTER)
                    ->sort()
                    ->render(fn (Event $event) => $event->is_published
                        ? '<span class="badge bg-success-lt">Да</span>'
                        : '<span class="badge bg-secondary-lt">Нет</span>'),

                TD::make('Действия')
                    ->width('100px')
                    ->align(TD::ALIGN_CENTER)
                    ->render(fn (Event $event) => DropDown::make()
                        ->icon('bs.three-dots-vertical')
                        ->list([
                            Link::make('Редактировать')
                                ->route('platform.afisha.events.edit', $event)
                                ->icon('bs.pencil'),

                            Button::make('Удалить')
                                ->icon('bs.trash3')
                                ->confirm('Событие будет удалено без возможности восстановления. Продолжить?')
                                ->method('remove', ['id' => $event->id]),
                        ])),
            ]),
        ];
    }

    public function remove(Request $request): void
    {
        Event::findOrFail($request->get('id'))->delete();

        Toast::info('Событие удалено.');
    }
}
