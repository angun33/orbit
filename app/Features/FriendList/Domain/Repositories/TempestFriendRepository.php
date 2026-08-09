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
        return array_values(
            $this
                ->select()
                ->with('groups', 'notes')
                ->orderBy('friends.name')
                ->all(),
        );
    }

    public function find(int $id): ?Friend
    {
        // @mago-ignore analysis:mixed-return-statement
        return $this
            ->select()
            ->with('groups', 'facts', 'notes')
            ->whereField('id', $id)
            ->first();
    }

    /** @return SelectQueryBuilder<Friend> */
    private function select(): SelectQueryBuilder
    {
        // @mago-ignore analysis:invalid-return-statement
        return query(Friend::class)->select();
    }
}
