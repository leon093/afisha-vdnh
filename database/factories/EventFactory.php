<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::ucfirst($this->faker->unique()->words(4, true));
        $startsAt = $this->faker->dateTimeBetween('now', '+2 months');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 100000),
            'description' => $this->faker->paragraphs(2, true),
            'venue' => $this->faker->randomElement(['Павильон № 1 «Центральный»', 'Музей космонавтики', 'Зелёный театр']),
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+'.$this->faker->numberBetween(0, 30).' days'),
            'price_from' => $this->faker->numberBetween(0, 2500),
            'image_url' => null,
            'is_published' => true,
        ];
    }

    /**
     * Indicate that the event is not published.
     */
    public function unpublished(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}
