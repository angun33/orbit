<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\User;

interface UserRepository
{
    /**
     * Returns the first user in the system.
     *
     * There is no authentication yet, so writes are attributed to this user.
     */
    public function first(): ?User;
}
