<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Friend;
use Tempest\Container\Autowire;
use Tempest\Database\Builder\QueryBuilders\SelectQueryBuilder;

use function Tempest\Database\query;

#[Autowire]
final readonly class TempestFriendRepository implements FriendRepository
{
    public function all(): array
    {
        /** @var list<Friend> $friends */
        $friends = $this
            ->select()
            ->with('groups', 'notes')
            ->orderBy('friends.name')
            ->all();

        return $friends;
    }

    /** @return SelectQueryBuilder<Friend> */
    private function select(): SelectQueryBuilder
    {
        // @mago-ignore analysis:invalid-return-statement
        return query(Friend::class)->select();
    }
}
