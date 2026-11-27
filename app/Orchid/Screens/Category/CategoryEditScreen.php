<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Category;

use App\Models\Category;
use App\Orchid\Concerns\GeneratesUniqueSlug;
use App\Orchid\Layouts\Category\CategoryEditLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Screen;
use Orchid\Support\Color;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class CategoryEditScreen extends Screen
{
    use GeneratesUniqueSlug;

    /**
     * @var Category
     */
    public $category;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(Category $category): iterable
    {
        return [
            'category' => $category,
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return $this->category->exists ? 'Редактирование категории' : 'Новая категория';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Категория, доступная для фильтрации событий афиши.';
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
            Button::make('Удалить')
                ->icon('bs.trash3')
                ->confirm('Категория будет удалена, а события останутся без неё. Продолжить?')
                ->method('remove')
                ->canSee($this->category->exists),

            Button::make('Сохранить')
                ->icon('bs.check-circle')
                ->method('save'),

            Link::make('К списку')
                ->icon('bs.arrow-left')
                ->route('platform.afisha.categories'),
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
            Layout::block(CategoryEditLayout::class)
                ->title('Основные данные')
                ->commands(
                    Button::make('Сохранить')
                        ->type(Color::BASIC)
                        ->icon('bs.check-circle')
                        ->method('save')
                ),
        ];
    }

    public function save(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'category.name' => ['required', 'string', 'max:255'],
            'category.slug' => ['nullable', 'string', 'max:255'],
            'category.description' => ['nullable', 'string'],
            'category.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = $request->input('category');

        $data['slug'] = $this->uniqueSlug(
            Category::class,
            (string) ($data['slug'] ?? '') ?: $data['name'],
            $category
        );
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['description'] = ($data['description'] ?? null) ?: null;

        $category->fill($data)->save();

        Toast::info('Категория сохранена.');

        return redirect()->route('platform.afisha.categories');
    }

    public function remove(Category $category): RedirectResponse
    {
        $category->delete();

        Toast::info('Категория удалена.');

        return redirect()->route('platform.afisha.categories');
    }
}
