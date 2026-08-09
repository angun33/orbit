<?php

declare(strict_types=1);

namespace App\Features\FriendList;

final readonly class FriendList
{
    /**
     * @param list<FriendGroupSection> $sections
     */
    public function __construct(
        public array $sections,
        public int $total,
    ) {}
}
