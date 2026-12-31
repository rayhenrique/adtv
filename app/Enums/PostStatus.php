<?php

declare(strict_types=1);

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::PendingReview => 'Aguardando Revisão',
            self::Published => 'Publicado',
            self::Rejected => 'Devolvido',
            self::Archived => 'Arquivado',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::PendingReview => 'amber',
            self::Published => 'emerald',
            self::Rejected => 'rose',
            self::Archived => 'slate',
        };
    }

    public function isEditableByCorrespondente(): bool
    {
        return $this === self::Draft || $this === self::Rejected;
    }
}
