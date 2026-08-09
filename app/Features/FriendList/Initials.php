<?php

declare(strict_types=1);

namespace App\Features\FriendList;

final class Initials
{
    public static function from(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return implode('', array_map(
            fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
            array_slice($parts, 0, 2),
        ));
    }
}
