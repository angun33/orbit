<?php

declare(strict_types=1);

namespace App\Features\FriendList;

final readonly class FriendGroupSection
{
    /**
     * @param list<FriendListItem> $friends
     */
    public function __construct(
        public ?string $name,
        public array $friends,
    ) {}
}
