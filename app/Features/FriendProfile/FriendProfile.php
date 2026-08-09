<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use App\Features\FriendList\Accent;
use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Initials;

final readonly class FriendProfile
{
    /**
     * @param list<ProfileNote> $notes
     */
    public function __construct(
        public Friend $friend,
        public Accent $accent,
        public array $notes,
    ) {}

    public function initials(): string
    {
        return Initials::from($this->friend->name);
    }
}
