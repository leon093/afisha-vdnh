<?php

declare(strict_types=1);

namespace App\Orchid\Screens;

use App\Models\Category;
use App\Models\Event;
use Orchid\Screen\Action;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class PlatformScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        $eventMetrics = Event::query()
            ->where('is_published', true)
            ->selectRaw(
                'COUNT(*) as published, SUM(CASE WHEN ends_at >= ? THEN 1 ELSE 0 END) as upcoming',
                [now()->startOfDay()]
            )
            ->first();

        return [
            'metrics' => [
                'events' => (string) ($eventMetrics?->published ?? 0),
                'upcoming' => (string) ($eventMetrics?->upcoming ?? 0),
                'categories' => (string) Category::query()->count(),
            ],
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'Афиша ВДНХ';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Управление событиями и категориями афиши.';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [];
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]
     */
    public function layout(): iterable
    {
        return [
            Layout::metrics([
                'Опубликовано событий' => 'metrics.events',
                'Актуальных событий' => 'metrics.upcoming',
                'Категорий' => 'metrics.categories',
            ]),

            Layout::view('platform::partials.update-assets'),
            Layout::view('platform::partials.welcome'),
        ];
    }
}
