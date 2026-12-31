<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Correspondente = 'correspondente';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Editor => 'Editor',
            self::Correspondente => 'Correspondente',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function canReviewPosts(): bool
    {
        return $this === self::Admin || $this === self::Editor;
    }
}
