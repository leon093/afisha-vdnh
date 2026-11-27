<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Categories of the VDNH events poster.
     *
     * @var array<int, array{name: string, slug: string, description: string, sort_order: int}>
     */
    private const CATEGORIES = [
        [
            'name' => 'Выставки',
            'slug' => 'vystavki',
            'description' => 'Постоянные и временные экспозиции павильонов и музеев ВДНХ.',
            'sort_order' => 10,
        ],
        [
            'name' => 'Концерты',
            'slug' => 'koncerty',
            'description' => 'Живая музыка на Зелёном театре, площадях и в музеях ВДНХ.',
            'sort_order' => 20,
        ],
        [
            'name' => 'Фестивали',
            'slug' => 'festivali',
            'description' => 'Городские, гастрономические и семейные фестивали на территории ВДНХ.',
            'sort_order' => 30,
        ],
        [
            'name' => 'Экскурсии',
            'slug' => 'ekskursii',
            'description' => 'Пешие и тематические экскурсии по исторической территории и павильонам.',
            'sort_order' => 40,
        ],
        [
            'name' => 'Мастер-классы',
            'slug' => 'master-klassy',
            'description' => 'Практические занятия для взрослых и детей в Доме ремёсел и павильонах.',
            'sort_order' => 50,
        ],
        [
            'name' => 'Спектакли',
            'slug' => 'spektakli',
            'description' => 'Театральные постановки для всей семьи в Театре сказок.',
            'sort_order' => 60,
        ],
        [
            'name' => 'Ярмарки',
            'slug' => 'yarmarki',
            'description' => 'Сезонные и фермерские ярмарки на площадях и аллеях ВДНХ.',
            'sort_order' => 70,
        ],
        [
            'name' => 'Лекции',
            'slug' => 'lekcii',
            'description' => 'Публичные лекции о космосе, архитектуре, искусстве и городе.',
            'sort_order' => 80,
        ],
        [
            'name' => 'Спорт',
            'slug' => 'sport',
            'description' => 'Турниры, забеги и спортивные события на территории ВДНХ.',
            'sort_order' => 90,
        ],
        [
            'name' => 'Детям',
            'slug' => 'detyam',
            'description' => 'События для детей и всей семьи: спектакли, мастер-классы, выставки.',
            'sort_order' => 100,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
