<?php

declare(strict_types=1);

namespace App\Enums;

enum BannerPosition: string
{
    case Hero = 'hero';
    case SidebarCampaign = 'sidebar_campaign';

    public function label(): string
    {
        return match ($this) {
            self::Hero => 'Hero Slider (Topo)',
            self::SidebarCampaign => 'Banner Lateral de Campanha',
        };
    }
}
