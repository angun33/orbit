<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class User
{
    public PrimaryKey $id;

    public function __construct(
        public string $name,
        public string $email,
        public DateTime $created_at,
    ) {}
}
