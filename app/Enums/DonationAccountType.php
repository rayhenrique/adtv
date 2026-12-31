<?php

declare(strict_types=1);

namespace App\Enums;

enum DonationAccountType: string
{
    case Bank = 'bank';
    case Pix = 'pix';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Conta Bancária',
            self::Pix => 'Chave PIX',
        };
    }
}
