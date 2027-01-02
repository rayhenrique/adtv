<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\HtmlSanitizerService;
use Database\Factories\CongregationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Congregation extends Model
{
    /** @use HasFactory<CongregationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'neighborhood',
        'address',
        'pastor_name',
        'phone',
        'service_schedule',
        'maps_url',
        'photo_path',
        'description',
        'is_headquarters',
        'is_active',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_headquarters' => 'boolean',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function renderedDescription(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->description);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeHeadquarters(Builder $query): Builder
    {
        return $query->where('is_headquarters', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_headquarters')
            ->orderBy('display_order')
            ->orderBy('name');
    }

    public function scopeForHome(Builder $query): Builder
    {
        return $query->active()->ordered();
    }
}
