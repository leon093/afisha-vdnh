<?php

declare(strict_types=1);

namespace App\Orchid;

use Orchid\Platform\Dashboard;
use Orchid\Platform\ItemPermission;
use Orchid\Platform\OrchidServiceProvider;
use Orchid\Screen\Actions\Menu;
use Orchid\Support\Color;

class PlatformProvider extends OrchidServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot(Dashboard $dashboard): void
    {
        parent::boot($dashboard);

        // ...
    }

    /**
     * Register the application menu.
     *
     * @return Menu[]
     */
    public function menu(): array
    {
        return [
            Menu::make('Главная')
                ->icon('bs.house')
                ->title('Навигация')
                ->route(config('platform.index')),

            Menu::make('События')
                ->icon('bs.calendar-event')
                ->title('Афиша')
                ->route('platform.afisha.events')
                ->permission('platform.afisha.events'),

            Menu::make('Категории')
                ->icon('bs.tags')
                ->route('platform.afisha.categories')
                ->permission('platform.afisha.categories')
                ->divider(),

            Menu::make(__('Users'))
                ->icon('bs.people')
                ->route('platform.systems.users')
                ->permission('platform.systems.users')
                ->title(__('Access Controls')),

            Menu::make(__('Roles'))
                ->icon('bs.shield')
                ->route('platform.systems.roles')
                ->permission('platform.systems.roles')
                ->divider(),

            Menu::make('OpenAPI (Swagger)')
                ->icon('bs.box-arrow-up-right')
                ->title('Документация')
                ->url('/api/openapi.json')
                ->target('_blank'),

            Menu::make('Orchid Documentation')
                ->icon('bs.box-arrow-up-right')
                ->url('https://orchid.software/en/docs')
                ->target('_blank')
                ->badge(fn () => Dashboard::version(), Color::DARK),
        ];
    }

    /**
     * Register permissions for the application.
     *
     * @return ItemPermission[]
     */
    public function permissions(): array
    {
        return [
            ItemPermission::group('Афиша')
                ->addPermission('platform.afisha.events', 'События')
                ->addPermission('platform.afisha.categories', 'Категории'),

            ItemPermission::group(__('System'))
                ->addPermission('platform.systems.roles', __('Roles'))
                ->addPermission('platform.systems.users', __('Users')),
        ];
    }
}
