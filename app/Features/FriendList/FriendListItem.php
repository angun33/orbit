<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use App\Features\FriendList\Domain\Friend;

final readonly class FriendListItem
{
    /**
     * @param array{solid: string, soft: string, text: string, dot: string} $accent
     */
    public function __construct(
        public Friend $friend,
        public array $accent,
        public ?string $lastContact,
    ) {}

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->friend->name)) ?: [];

        return implode('', array_map(
            fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
            array_slice($parts, 0, 2),
        ));
    }
}
