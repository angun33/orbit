<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\BelongsToMany;
use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class Group
{
    public PrimaryKey $id;

    public ?User $user = null;

    /** @var \App\Features\FriendList\Domain\Friend[] */
    #[BelongsToMany(pivot: 'friend_group')]
    public array $friends = [];

    public function __construct(
        public string $name,
        public DateTime $created_at,
    ) {}
}
