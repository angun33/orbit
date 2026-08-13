<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\RelativeTime;

final readonly class ProfileNote
{
    public function __construct(
        public Note $note,
        public string $time,
    ) {}

    public static function from(Note $note): self
    {
        return new self(
            note: $note,
            time: RelativeTime::format($note->created_at),
        );
    }
}
