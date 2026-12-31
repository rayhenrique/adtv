<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BannerPosition;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'position',
        'title',
        'subtitle',
        'image_path',
        'link_url',
        'button_label',
        'open_in_new_tab',
        'starts_at',
        'ends_at',
        'display_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => BannerPosition::class,
            'open_in_new_tab' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePosition(Builder $query, BannerPosition $position): Builder
    {
        return $query->where('position', $position);
    }

    public function scopeVisibleNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->active()
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scopeForHome(Builder $query, ?BannerPosition $position = null): Builder
    {
        return $query
            ->visibleNow()
            ->when($position !== null, fn (Builder $q): Builder => $q->position($position))
            ->orderBy('display_order')
            ->orderByDesc('created_at');
    }
}
