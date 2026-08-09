<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Friend;

interface FriendRepository
{
    /**
     * @return list<Friend>
     */
    public function all(): array;

    public function find(int $id): ?Friend;
}
