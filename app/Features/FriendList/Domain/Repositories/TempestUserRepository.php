<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\User;
use Tempest\Container\Autowire;

use function Tempest\Database\query;

#[Autowire]
final readonly class TempestUserRepository implements UserRepository
{
    public function first(): ?User
    {
        // @mago-ignore analysis:invalid-return-statement
        return query(User::class)->select()->first();
    }
}
