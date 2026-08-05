<?php

declare(strict_types=1);

namespace App\Domain;

use Tempest\Database\BelongsToMany;
use Tempest\Database\IsDatabaseModel;
use Tempest\DateTime\DateTime;

final class Group
{
    use IsDatabaseModel;

    public ?User $user = null;

    /** @var \App\Domain\Friend[] */
    #[BelongsToMany(pivot: 'friend_group')]
    public array $friends = [];

    public function __construct(
        public string $name,
        public DateTime $created_at,
    ) {}
}
