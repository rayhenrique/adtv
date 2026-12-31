<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class PortalCache
{
    public const HOME_DATA = 'portal.home.data';

    public const NAVIGATION_MENU = 'portal.navigation.menu';

    public const SITE_SETTINGS = 'portal.site.settings';

    public const SITEMAP_XML = 'portal.sitemap.xml';

    public static function forgetHome(): void
    {
        Cache::forget(self::HOME_DATA);
    }

    public static function forgetNavigation(): void
    {
        Cache::forget(self::NAVIGATION_MENU);
    }

    public static function forgetSettings(): void
    {
        Cache::forget(self::SITE_SETTINGS);
    }

    public static function forgetSitemap(): void
    {
        Cache::forget(self::SITEMAP_XML);
    }

    public static function forgetAll(): void
    {
        self::forgetHome();
        self::forgetNavigation();
        self::forgetSettings();
        self::forgetSitemap();
    }
}
