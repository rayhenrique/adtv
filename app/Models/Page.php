<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PageMenuGroup;
use App\Services\HtmlSanitizerService;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'content',
        'cover_image_path',
        'menu_group',
        'display_order',
        'is_published',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menu_group' => PageMenuGroup::class,
            'display_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function renderedContent(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->content);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeInMenuGroup(Builder $query, PageMenuGroup $group): Builder
    {
        return $query->published()->where('menu_group', $group)->ordered();
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('title');
    }
}
