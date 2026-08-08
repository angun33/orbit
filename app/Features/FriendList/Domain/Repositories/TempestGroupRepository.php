<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Group;
use Tempest\Container\Autowire;
use Tempest\Database\Builder\QueryBuilders\SelectQueryBuilder;

use function Tempest\Database\query;

#[Autowire]
final readonly class TempestGroupRepository implements GroupRepository
{
    public function all(): array
    {
        /** @var list<Group> $groups */
        $groups = $this
            ->select()
            ->orderBy('name')
            ->all();

        return $groups;
    }

    /** @return SelectQueryBuilder<Group> */
    private function select(): SelectQueryBuilder
    {
        // @mago-ignore analysis:invalid-return-statement
        return query(Group::class)->select();
    }
}
