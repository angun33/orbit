<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use App\Features\FriendList\Domain\Friend;

/**
 * Maps a friend's stored accent token to a set of Tailwind class names.
 *
 * The accent is data-driven (stored on the friend, never hardcoded in views)
 * and expanded here so every colour variant stays discoverable by the
 * Tailwind JIT compiler in source files.
 */
final class Accent
{
    /**
     * @var array<string, array{solid: string, soft: string, text: string, dot: string, border: string}>
     */
    private const array MAP = [
        'emerald' => ['solid' => 'bg-emerald-500', 'soft' => 'from-emerald-500/10', 'text' => 'text-emerald-600', 'dot' => 'bg-emerald-500', 'border' => 'border-emerald-500'],
        'rose' => ['solid' => 'bg-rose-500', 'soft' => 'from-rose-500/10', 'text' => 'text-rose-600', 'dot' => 'bg-rose-500', 'border' => 'border-rose-500'],
        'sky' => ['solid' => 'bg-sky-500', 'soft' => 'from-sky-500/10', 'text' => 'text-sky-600', 'dot' => 'bg-sky-500', 'border' => 'border-sky-500'],
        'amber' => ['solid' => 'bg-amber-500', 'soft' => 'from-amber-500/10', 'text' => 'text-amber-600', 'dot' => 'bg-amber-500', 'border' => 'border-amber-500'],
        'violet' => ['solid' => 'bg-violet-500', 'soft' => 'from-violet-500/10', 'text' => 'text-violet-600', 'dot' => 'bg-violet-500', 'border' => 'border-violet-500'],
        'teal' => ['solid' => 'bg-teal-500', 'soft' => 'from-teal-500/10', 'text' => 'text-teal-600', 'dot' => 'bg-teal-500', 'border' => 'border-teal-500'],
        'fuchsia' => ['solid' => 'bg-fuchsia-500', 'soft' => 'from-fuchsia-500/10', 'text' => 'text-fuchsia-600', 'dot' => 'bg-fuchsia-500', 'border' => 'border-fuchsia-500'],
        'indigo' => ['solid' => 'bg-indigo-500', 'soft' => 'from-indigo-500/10', 'text' => 'text-indigo-600', 'dot' => 'bg-indigo-500', 'border' => 'border-indigo-500'],
        'orange' => ['solid' => 'bg-orange-500', 'soft' => 'from-orange-500/10', 'text' => 'text-orange-600', 'dot' => 'bg-orange-500', 'border' => 'border-orange-500'],
        'cyan' => ['solid' => 'bg-cyan-500', 'soft' => 'from-cyan-500/10', 'text' => 'text-cyan-600', 'dot' => 'bg-cyan-500', 'border' => 'border-cyan-500'],
        'lime' => ['solid' => 'bg-lime-500', 'soft' => 'from-lime-500/10', 'text' => 'text-lime-600', 'dot' => 'bg-lime-500', 'border' => 'border-lime-500'],
        'red' => ['solid' => 'bg-red-500', 'soft' => 'from-red-500/10', 'text' => 'text-red-600', 'dot' => 'bg-red-500', 'border' => 'border-red-500'],
    ];

    /**
     * @return array{solid: string, soft: string, text: string, dot: string, border: string}
     */
    public static function classes(string $token): array
    {
        return self::MAP[$token] ?? self::MAP['emerald'];
    }

    /**
     * @return array{solid: string, soft: string, text: string, dot: string, border: string}
     */
    public static function forFriend(Friend $friend): array
    {
        return self::classes($friend->accent);
    }
}
