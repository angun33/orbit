<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class Fact
{
    public PrimaryKey $id;

    public ?User $user = null;

    public ?Friend $friend = null;

    public function __construct(
        public string $key,
        public string $value,
        public DateTime $updated_at,
    ) {}
}
