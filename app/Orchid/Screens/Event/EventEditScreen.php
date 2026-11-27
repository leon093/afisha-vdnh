<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Event;

use App\Models\Event;
use App\Orchid\Concerns\GeneratesUniqueSlug;
use App\Orchid\Layouts\Event\EventEditLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Screen;
use Orchid\Support\Color;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class EventEditScreen extends Screen
{
    use GeneratesUniqueSlug;

    /**
     * @var Event
     */
    public $event;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(Event $event): iterable
    {
        if (! $event->exists) {
            $event->is_published = true;
        }

        return [
            'event' => $event->exists ? $event->load('categories') : $event,
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return $this->event->exists ? 'Редактирование события' : 'Новое событие';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Событие афиши ВДНХ: описание, даты, место проведения и категории.';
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
            Button::make('Удалить')
                ->icon('bs.trash3')
                ->confirm('Событие будет удалено без возможности восстановления. Продолжить?')
                ->method('remove')
                ->canSee($this->event->exists),

            Button::make('Сохранить')
                ->icon('bs.check-circle')
                ->method('save'),

            Link::make('К списку')
                ->icon('bs.arrow-left')
                ->route('platform.afisha.events'),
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
            Layout::block(EventEditLayout::class)
                ->title('Данные события')
                ->commands(
                    Button::make('Сохранить')
                        ->type(Color::BASIC)
                        ->icon('bs.check-circle')
                        ->method('save')
                ),
        ];
    }

    public function save(Request $request, Event $event): RedirectResponse
    {
        $request->validate([
            'event.title' => ['required', 'string', 'max:255'],
            'event.slug' => ['nullable', 'string', 'max:255'],
            'event.description' => ['required', 'string'],
            'event.venue' => ['nullable', 'string', 'max:255'],
            'event.starts_at' => ['required', 'date'],
            'event.ends_at' => ['required', 'date', 'after_or_equal:event.starts_at'],
            'event.price_from' => ['nullable', 'integer', 'min:0'],
            'event.image_url' => ['nullable', 'url', 'max:2048'],
            'event.is_published' => ['nullable', 'boolean'],
            'event.categories' => ['nullable', 'array'],
            'event.categories.*' => ['integer', 'exists:categories,id'],
        ]);

        $data = $request->input('event');

        $data['slug'] = $this->uniqueSlug(
            Event::class,
            (string) ($data['slug'] ?? '') ?: $data['title'],
            $event
        );
        $data['is_published'] = $request->exists('event.is_published')
            ? $request->boolean('event.is_published')
            : $event->is_published;
        $data['price_from'] = filled($data['price_from'] ?? null) ? (int) $data['price_from'] : null;
        $data['image_url'] = ($data['image_url'] ?? null) ?: null;
        $data['venue'] = ($data['venue'] ?? null) ?: null;

        $hasCategories = $request->exists('event.categories');
        $categories = $data['categories'] ?? [];
        unset($data['categories']);

        $event->fill($data)->save();

        if ($hasCategories) {
            $event->categories()->sync((array) $categories);
        }

        Toast::info('Событие сохранено.');

        return redirect()->route('platform.afisha.events');
    }

    public function remove(Event $event): RedirectResponse
    {
        $event->delete();

        Toast::info('Событие удалено.');

        return redirect()->route('platform.afisha.events');
    }
}
