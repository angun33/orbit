<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use App\Features\FriendList\Domain\Friend;

final readonly class FriendListItem
{
    public function __construct(
        public Friend $friend,
        public Accent $accent,
        public ?string $lastContact,
    ) {}

    public function initials(): string
    {
        return Initials::from($this->friend->name);
    }
}
