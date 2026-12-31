<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Services\HtmlSanitizerService;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'title',
        'slug',
        'excerpt',
        'content',
        'cover_image_path',
        'cover_caption',
        'category_id',
        'congregation_id',
        'author_id',
        'created_by',
        'reviewed_by',
        'status',
        'review_notes',
        'reviewed_at',
        'published_at',
        'is_hero',
        'is_featured',
        'views_count',
        'external_source_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => PostStatus::class,
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'is_hero' => 'boolean',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class)->orderBy('display_order');
    }

    public function renderedContent(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->content);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', PostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeOfType(Builder $query, PostType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForMissions(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('type', PostType::Mission)
                ->orWhereHas('category', fn (Builder $categoryQuery): Builder => $categoryQuery->where('slug', 'missoes'));
        });
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('status', PostStatus::PendingReview);
    }

    public function scopeHero(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('is_hero', true)
            ->orderByDesc('published_at');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('is_featured', true)
            ->orderByDesc('published_at');
    }

    public function scopeForHome(Builder $query, ?PostType $type = null): Builder
    {
        return $query
            ->published()
            ->when($type !== null, fn (Builder $q): Builder => $q->ofType($type))
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at');
    }
}
