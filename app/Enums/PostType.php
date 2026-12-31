<?php

declare(strict_types=1);

namespace App\Enums;

enum PostType: string
{
    case News = 'news';
    case Article = 'article';
    case Mission = 'mission';
    case BibleLesson = 'bible_lesson';

    public function label(): string
    {
        return match ($this) {
            self::News => 'Notícia',
            self::Article => 'Artigo',
            self::Mission => 'Missões',
            self::BibleLesson => 'Lição Bíblica',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::News => 'Notícias',
            self::Article => 'Artigos',
            self::Mission => 'Missões',
            self::BibleLesson => 'Lições Bíblicas',
        };
    }
}
