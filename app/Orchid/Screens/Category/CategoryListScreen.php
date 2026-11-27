<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Category;

use App\Models\Category;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class CategoryListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'categories' => Category::query()
                ->withCount('events')
                ->filters()
                ->defaultSort('sort_order')
                ->paginate(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'Категории афиши';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Категории, по которым посетители могут фильтровать события.';
    }

    public function permission(): ?iterable
    {
        return [
            'platform.afisha.categories',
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
            Link::make('Добавить категорию')
                ->icon('bs.plus-circle')
                ->route('platform.afisha.categories.create'),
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
            Layout::table('categories', [
                TD::make('id', 'ID')
                    ->width('80')
                    ->sort(),

                TD::make('name', 'Название')
                    ->cantHide()
                    ->filter(Input::make())
                    ->sort()
                    ->render(fn (Category $category) => Link::make($category->name)
                        ->route('platform.afisha.categories.edit', $category)),

                TD::make('slug', 'Slug')
                    ->filter(Input::make())
                    ->sort(),

                TD::make('events_count', 'Событий')
                    ->width('110')
                    ->align(TD::ALIGN_CENTER),

                TD::make('sort_order', 'Сортировка')
                    ->width('130')
                    ->align(TD::ALIGN_CENTER)
                    ->sort(),

                TD::make('Действия')
                    ->width('100px')
                    ->align(TD::ALIGN_CENTER)
                    ->render(fn (Category $category) => DropDown::make()
                        ->icon('bs.three-dots-vertical')
                        ->list([
                            Link::make('Редактировать')
                                ->route('platform.afisha.categories.edit', $category)
                                ->icon('bs.pencil'),

                            Button::make('Удалить')
                                ->icon('bs.trash3')
                                ->confirm('Категория будет удалена, а события останутся без неё. Продолжить?')
                                ->method('remove', ['id' => $category->id]),
                        ])),
            ]),
        ];
    }

    public function remove(Request $request): void
    {
        Category::findOrFail($request->get('id'))->delete();

        Toast::info('Категория удалена.');
    }
}
