<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use App\Features\FriendList\Domain\Friend;

final readonly class FriendListItem
{
    /**
     * @param array{solid: string, soft: string, text: string, dot: string, border: string} $accent
     */
    public function __construct(
        public Friend $friend,
        public array $accent,
        public ?string $lastContact,
    ) {}

    public function initials(): string
    {
        return Initials::from($this->friend->name);
    }
}
