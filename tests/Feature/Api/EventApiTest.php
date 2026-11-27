<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_paginated_published_events(): void
    {
        Event::factory()->create(['title' => 'Первое событие']);
        Event::factory()->create(['title' => 'Второе событие']);
        Event::factory()->unpublished()->create(['title' => 'Черновик']);

        $response = $this->getJson('/api/events?per_page=1');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'title', 'slug', 'description', 'venue', 'starts_at', 'ends_at', 'price_from', 'image_url', 'categories'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_it_filters_events_by_single_category(): void
    {
        $exhibitions = $this->category('vystavki', 'Выставки');
        $concerts = $this->category('koncerty', 'Концерты');

        $this->eventInCategories(['vystavki'], ['slug' => 'vystavka']);
        $this->eventInCategories(['koncerty'], ['slug' => 'koncert']);

        $response = $this->getJson('/api/events?categories[]=vystavki');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'vystavka')
            ->assertJsonPath('data.0.categories.0.slug', $exhibitions->slug);
    }

    public function test_it_filters_events_by_multiple_categories_using_or_logic(): void
    {
        $this->category('vystavki', 'Выставки');
        $this->category('koncerty', 'Концерты');
        $this->category('sport', 'Спорт');

        $this->eventInCategories(['vystavki'], ['slug' => 'vystavka']);
        $this->eventInCategories(['koncerty'], ['slug' => 'koncert']);
        $this->eventInCategories(['sport'], ['slug' => 'turnir']);

        $response = $this->getJson('/api/events?categories[]=vystavki&categories[]=koncerty');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $slugs = collect($response->json('data'))->pluck('slug')->all();

        $this->assertContains('vystavka', $slugs);
        $this->assertContains('koncert', $slugs);
        $this->assertNotContains('turnir', $slugs);
    }

    public function test_it_filters_events_by_date_range_using_interval_intersection(): void
    {
        Event::factory()->create([
            'slug' => 'past',
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDays(5),
        ]);

        Event::factory()->create([
            'slug' => 'current',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(2),
        ]);

        Event::factory()->create([
            'slug' => 'future',
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(10),
        ]);

        $today = now()->toDateString();

        $response = $this->getJson("/api/events?date_from={$today}&date_to={$today}");

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'current');
    }

    public function test_it_hides_unpublished_events(): void
    {
        $this->category('vystavki', 'Выставки');

        $this->eventInCategories(['vystavki'], ['slug' => 'published']);
        $this->eventInCategories(['vystavki'], ['slug' => 'draft', 'is_published' => false]);

        $response = $this->getJson('/api/events?categories[]=vystavki');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'published');
    }

    public function test_validation_errors_are_json_without_accept_header(): void
    {
        $response = $this->get('/api/events?date_from=2026-12-10&date_to=2026-12-01');

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('date_to');
    }

    public function test_it_rejects_duplicate_categories(): void
    {
        $this->category('vystavki', 'Выставки');

        $this->getJson('/api/events?categories[]=vystavki&categories[]=vystavki')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('categories.0');
    }

    public function test_it_validates_query_parameters(): void
    {
        $this->getJson('/api/events?date_from=2026-12-10&date_to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');

        $this->getJson('/api/events?date_from=01.12.2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_from');

        $this->getJson('/api/events?categories[]=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('categories.0');

        $this->getJson('/api/events?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->getJson('/api/events?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_it_shows_a_published_event_by_slug(): void
    {
        $this->category('vystavki', 'Выставки');

        $this->eventInCategories(['vystavki'], [
            'slug' => 'vystavka-rossiya',
            'title' => 'Выставка «Россия»',
        ]);

        $this->getJson('/api/events/vystavka-rossiya')
            ->assertOk()
            ->assertJsonPath('data.slug', 'vystavka-rossiya')
            ->assertJsonPath('data.title', 'Выставка «Россия»')
            ->assertJsonPath('data.categories.0.slug', 'vystavki');
    }

    public function test_it_returns_404_for_unknown_or_unpublished_event(): void
    {
        $this->getJson('/api/events/unknown')->assertNotFound();

        Event::factory()->unpublished()->create(['slug' => 'draft']);

        $this->getJson('/api/events/draft')->assertNotFound();
    }

    public function test_it_returns_categories_with_published_events_count(): void
    {
        $this->category('vystavki', 'Выставки', 10);
        $this->category('koncerty', 'Концерты', 20);

        $this->eventInCategories(['vystavki']);
        $this->eventInCategories(['vystavki']);
        $this->eventInCategories(['vystavki'], ['is_published' => false]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'vystavki')
            ->assertJsonPath('data.0.events_count', 2)
            ->assertJsonPath('data.1.slug', 'koncerty')
            ->assertJsonPath('data.1.events_count', 0);
    }

    public function test_openapi_specification_is_available(): void
    {
        $response = $this->getJson('/api/openapi.json');

        $response
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('info.title', 'VDNH Events Poster API');

        $this->assertArrayHasKey('/api/events', $response->json('paths'));
    }

    private function category(string $slug, string $name, int $sortOrder = 0): Category
    {
        return Category::factory()->create([
            'slug' => $slug,
            'name' => $name,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * @param  array<int, string>  $categorySlugs
     * @param  array<string, mixed>  $attributes
     */
    private function eventInCategories(array $categorySlugs, array $attributes = []): Event
    {
        $event = Event::factory()->create($attributes);

        $event->categories()->attach(
            Category::query()->whereIn('slug', $categorySlugs)->pluck('id')
        );

        return $event;
    }
}
