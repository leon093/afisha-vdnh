<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereDateStartEnd;
use Orchid\Screen\AsSource;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use AsSource;

    use Filterable;
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'venue',
        'starts_at',
        'ends_at',
        'price_from',
        'image_url',
        'is_published',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'price_from' => 'integer',
        'is_published' => 'boolean',
    ];

    /**
     * The attributes for which you can use filters in url.
     *
     * @var array<string, string>
     */
    protected $allowedFilters = [
        'id' => Where::class,
        'title' => Like::class,
        'starts_at' => WhereDateStartEnd::class,
        'ends_at' => WhereDateStartEnd::class,
        'is_published' => Where::class,
    ];

    /**
     * The attributes for which can use sort in url.
     *
     * @var array<int, string>
     */
    protected $allowedSorts = [
        'id',
        'title',
        'starts_at',
        'ends_at',
        'price_from',
        'is_published',
        'updated_at',
        'created_at',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Categories the event belongs to.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Limit the query to published events.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Limit the query to events belonging to at least one of the given category slugs.
     *
     * @param  array<int, string>  $slugs
     */
    public function scopeInCategories(Builder $query, array $slugs): Builder
    {
        return $query->whereHas('categories', function (Builder $query) use ($slugs): void {
            $query->whereIn('categories.slug', $slugs);
        });
    }

    /**
     * Limit the query to events that are still running on the given date (inclusive).
     */
    public function scopeActiveFrom(Builder $query, CarbonInterface|string $date): Builder
    {
        return $query->where(
            'ends_at',
            '>=',
            CarbonImmutable::parse($date)->setTimezone(config('app.timezone'))->startOfDay()
        );
    }

    /**
     * Limit the query to events that start on or before the given date (inclusive).
     */
    public function scopeActiveUntil(Builder $query, CarbonInterface|string $date): Builder
    {
        return $query->where(
            'starts_at',
            '<=',
            CarbonImmutable::parse($date)->setTimezone(config('app.timezone'))->endOfDay()
        );
    }
}
