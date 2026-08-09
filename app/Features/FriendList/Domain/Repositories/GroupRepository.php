<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Group;

interface GroupRepository
{
    /**
     * @return list<Group>
     */
    public function all(): array;
}
