<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use App\Features\FriendList\Domain\Note;

final readonly class ProfileNote
{
    public function __construct(
        public Note $note,
        public string $time,
    ) {}
}
