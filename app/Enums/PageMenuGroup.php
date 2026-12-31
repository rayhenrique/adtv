<?php

declare(strict_types=1);

namespace App\Enums;

enum PageMenuGroup: string
{
    case InstitutionalDropdown = 'institutional_dropdown';
    case Footer = 'footer';
    case Standalone = 'standalone';

    public function label(): string
    {
        return match ($this) {
            self::InstitutionalDropdown => 'Menu Institucional (Dropdown)',
            self::Footer => 'Rodapé',
            self::Standalone => 'Página Avulsa',
        };
    }
}
