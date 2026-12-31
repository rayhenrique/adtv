<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DonationAccountType;
use Database\Factories\DonationAccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DonationAccount extends Model
{
    /** @use HasFactory<DonationAccountFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'institution_name',
        'bank_code',
        'agency',
        'account_number',
        'operation',
        'pix_key',
        'pix_key_type',
        'holder_name',
        'display_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DonationAccountType::class,
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function scopeForHome(Builder $query): Builder
    {
        return $query->active()->ordered();
    }
}
