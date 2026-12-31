<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactMessageStatus: string
{
    case Unread = 'unread';
    case Read = 'read';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Unread => 'Não Lida',
            self::Read => 'Lida',
            self::Archived => 'Arquivada',
        };
    }
}
