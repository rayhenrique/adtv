<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\HtmlSanitizerService;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'description',
        'cover_image_path',
        'starts_at',
        'ends_at',
        'congregation_id',
        'location_name',
        'external_url',
        'is_published',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function renderedDescription(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->description);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at');
    }

    public function scopePast(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('starts_at', '<', now())
            ->orderByDesc('starts_at');
    }

    public function scopeForHome(Builder $query): Builder
    {
        return $query->upcoming();
    }
}
