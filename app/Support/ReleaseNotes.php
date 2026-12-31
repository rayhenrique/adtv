<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class ReleaseNotes
{
    public static function currentVersion(): string
    {
        return (string) config('releases.current', '1.0.0');
    }

    /**
     * @return list<array{
     *     version: string,
     *     date: string,
     *     title: string,
     *     summary: string,
     *     added: list<string>,
     *     changed: list<string>,
     *     fixed: list<string>
     * }>
     */
    public static function all(): array
    {
        /** @var list<array{version: string, date: string, title: string, summary: string, added: list<string>, changed: list<string>, fixed: list<string>}> $releases */
        $releases = config('releases.releases', []);

        return $releases;
    }

    /**
     * @return array{
     *     version: string,
     *     date: string,
     *     title: string,
     *     summary: string,
     *     added: list<string>,
     *     changed: list<string>,
     *     fixed: list<string>
     * }|null
     */
    public static function currentRelease(): ?array
    {
        $current = self::currentVersion();

        foreach (self::all() as $release) {
            if (($release['version'] ?? '') === $current) {
                return $release;
            }
        }

        return self::all()[0] ?? null;
    }

    public static function hasSeenCurrent(?User $user): bool
    {
        if ($user === null) {
            return true;
        }

        return $user->last_seen_version === self::currentVersion();
    }
}
